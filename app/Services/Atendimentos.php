<?php

namespace App\Services;

use App\Enums\ModalidadeAtendimento;
use App\Enums\ResultadoAtendimento;
use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use App\Support\Avisos;
use App\Support\DiasUteis;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Atendimento (núcleo D-77 a D-89; especificação 8.1).
 *
 * - Vários contatos, um principal para comunicações (D-78).
 * - Proposta versionada: cada mudança é uma versão nova; guarda a enviada e
 *   a aceita (D-83, D-86).
 * - Aceite abre o processo na etapa Fazer, com a tarefa Inicial (D-87 a D-89).
 * - Virtual sem gravação: aviso ao administrador depois de 2 dias úteis
 *   (D-80, D-85).
 */
class Atendimentos
{
    public const AVISO_GRAVACAO = 'atendimento_sem_gravacao';

    /**
     * Dias úteis até o aviso de gravação pendente ("48 horas, só em dias úteis", D-80).
     */
    public const DIAS_AVISO_GRAVACAO = 2;

    /**
     * Partes da proposta que podem ser enviadas separadamente (D-83).
     */
    public const CAMPOS_ENVIO = [
        'honorarios' => 'Tipo e valor dos honorários',
        'forma_pagamento' => 'Forma de pagamento',
        'condicoes' => 'Condições',
        'documentos' => 'Documentos necessários',
    ];

    public function __construct(private FluxoJuridico $fluxo) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $contatos
     * @param  list<int>  $responsaveis
     */
    public function criar(array $dados, array $contatos, int $principal, array $responsaveis): Atendimento
    {
        return DB::transaction(function () use ($dados, $contatos, $principal, $responsaveis): Atendimento {
            $atendimento = Atendimento::create($dados);
            $this->vincular($atendimento, $contatos, $principal, $responsaveis);

            return $atendimento;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $contatos
     * @param  list<int>  $responsaveis
     */
    public function atualizar(Atendimento $atendimento, array $dados, array $contatos, int $principal, array $responsaveis): Atendimento
    {
        return DB::transaction(function () use ($atendimento, $dados, $contatos, $principal, $responsaveis): Atendimento {
            $atendimento->update($dados);
            $this->vincular($atendimento, $contatos, $principal, $responsaveis);

            if (! $atendimento->gravacaoPendente()) {
                $this->encerrarAvisoDeGravacao($atendimento);
            }

            return $atendimento;
        });
    }

    /**
     * Proposta única do atendimento: cria na primeira vez e depois atualiza a mesma. Depois do aceite não muda (D-86, revista).
     *
     * @param  array<string, mixed>  $dados
     */
    public function novaProposta(Atendimento $atendimento, array $dados, User $autor): AtendimentoProposta
    {
        return DB::transaction(function () use ($atendimento, $dados, $autor): AtendimentoProposta {
            // Trava o atendimento: duas versões ao mesmo tempo não recebem o mesmo número.
            Atendimento::query()->whereKey($atendimento->id)->lockForUpdate()->first();

            if ($atendimento->propostas()->withTrashed()->whereNotNull('aceita_em')->exists()) {
                throw new LogicException('A proposta deste atendimento já foi aceita. Ela não pode mais ser alterada.');
            }

            // Proposta única por atendimento: a primeira vez cria, depois atualiza a mesma (sem novas versões).
            $proposta = $atendimento->propostas()->first();

            if ($proposta === null) {
                return $atendimento->propostas()->create([
                    ...$dados,
                    'versao' => 1,
                    'autor_id' => $autor->id,
                ]);
            }

            $proposta->update([...$dados, 'autor_id' => $autor->id]);

            return $proposta;
        });
    }

    /**
     * Registra o envio da proposta e devolve o link que abre o WhatsApp ou o
     * e-mail com o texto pronto (D-83; especificação 8.2, WhatsApp Web).
     *
     * @param  list<string>  $campos
     */
    public function registrarEnvio(AtendimentoProposta $proposta, string $canal, array $campos, User $autor): string
    {
        $atendimento = $proposta->atendimento;
        $contato = $atendimento->contatoPrincipal();

        if ($contato === null) {
            throw ValidationException::withMessages(['canal' => 'O atendimento não tem contato principal.']);
        }

        $texto = $this->textoDaProposta($proposta, $contato, $campos);
        $link = $canal === 'whatsapp'
            ? $this->linkWhatsApp($contato, $texto)
            : $this->linkEmail($contato, $texto, $proposta);

        DB::transaction(function () use ($proposta, $canal, $campos, $autor, $atendimento): void {
            $proposta->update(['enviada_em' => now(), 'canal_envio' => $canal]);

            $partes = count($campos) === count(self::CAMPOS_ENVIO)
                ? 'proposta completa'
                : collect($campos)->map(fn (string $campo): string => mb_strtolower(self::CAMPOS_ENVIO[$campo]))->implode(', ');

            $atendimento->registros()->create([
                'autor_id' => $autor->id,
                'texto' => 'Proposta enviada por '.($canal === 'whatsapp' ? 'WhatsApp' : 'e-mail')." ({$partes}).",
            ]);
        });

        return $link;
    }

    /**
     * Aceite: abre o processo e a tarefa Inicial (D-87 a D-89). O resultado do
     * atendimento passa a "processo aberto" quando ainda não foi informado.
     */
    /**
     * @param  list<array{objeto: ?string, area_id: ?int, tarefa: bool}>  $casos
     * @return list<Processo>
     */
    public function aceitar(AtendimentoProposta $proposta, User $autor, array $casos = []): array
    {
        return DB::transaction(function () use ($proposta, $autor, $casos): array {
            $atendimento = $proposta->atendimento;

            if ($atendimento->propostas()->whereNotNull('aceita_em')->exists()) {
                throw new LogicException('Este atendimento já tem uma proposta aceita.');
            }

            $processos = $this->fluxo->aceitarProposta($proposta, $autor, $casos);

            if ($atendimento->resultado === null) {
                $atendimento->update(['resultado' => ResultadoAtendimento::CasoAberto]);
            }

            $atendimento->registros()->create([
                'autor_id' => $autor->id,
                'texto' => 'Proposta aceita. Processo aberto na etapa Fazer, com a tarefa Inicial.',
            ]);

            return $processos;
        });
    }

    /**
     * Avisa o administrador dos atendimentos virtuais sem gravação depois de
     * 2 dias úteis, uma vez por atendimento (D-80, D-85).
     */
    public function avisarGravacoesPendentes(): int
    {
        if (! DiasUteis::eUtil(now())) {
            return 0;
        }

        $avisados = 0;

        Atendimento::query()
            ->with('contatos')
            ->where('modalidade', ModalidadeAtendimento::Virtual)
            ->where(fn ($consulta) => $consulta->whereNull('link_gravacao')->orWhere('link_gravacao', ''))
            ->whereNull('aviso_gravacao_em')
            ->whereNotNull('realizado_em')
            ->where('realizado_em', '<=', now()->subDays(self::DIAS_AVISO_GRAVACAO))
            ->orderBy('id')
            ->each(function (Atendimento $atendimento) use (&$avisados): void {
                if (DiasUteis::somar($atendimento->realizado_em, self::DIAS_AVISO_GRAVACAO)->isFuture()) {
                    return;
                }

                $contato = $atendimento->contatos->firstWhere('pivot.principal', true) ?? $atendimento->contatos->first();

                Avisos::paraAdministradores(
                    self::AVISO_GRAVACAO,
                    'Gravação pendente',
                    'O atendimento virtual de '.$atendimento->realizado_em->format('d/m/Y H:i')
                        .($contato ? " com {$contato->nome}" : '')
                        .' está sem o link da gravação. Anexe manualmente.',
                    ['atendimento_id' => $atendimento->id, 'contato_id' => $contato?->id, 'url' => route('atendimentos.show', $atendimento)],
                );

                $atendimento->update(['aviso_gravacao_em' => now()]);
                $avisados++;
            });

        return $avisados;
    }

    /**
     * @param  list<int>  $contatos
     * @param  list<int>  $responsaveis
     */
    private function vincular(Atendimento $atendimento, array $contatos, int $principal, array $responsaveis): void
    {
        $principal = in_array($principal, $contatos, true) ? $principal : $contatos[0];

        $atendimento->contatos()->sync(
            collect($contatos)->mapWithKeys(fn (int $id): array => [$id => ['principal' => $id === $principal]])->all(),
        );
        $atendimento->responsaveis()->sync($responsaveis);
    }

    private function encerrarAvisoDeGravacao(Atendimento $atendimento): void
    {
        DatabaseNotification::query()
            ->whereNull('read_at')
            ->where('data->tipo', self::AVISO_GRAVACAO)
            ->where('data->atendimento_id', $atendimento->id)
            ->update(['read_at' => now()]);
    }

    /**
     * @param  list<string>  $campos
     */
    private function textoDaProposta(AtendimentoProposta $proposta, Contato $contato, array $campos): string
    {
        $linhas = ["Olá, {$contato->nome}.", '', 'Segue a proposta do escritório:', ''];

        if (in_array('honorarios', $campos, true)) {
            $linhas[] = 'Honorários: '.$proposta->tipo_honorario->rotulo().', '.Avisos::dinheiro($proposta->valor);
        }

        if (in_array('forma_pagamento', $campos, true) && filled($proposta->forma_pagamento)) {
            $linhas[] = 'Forma de pagamento: '.$proposta->forma_pagamento;
        }

        if (in_array('condicoes', $campos, true) && filled($proposta->condicoes)) {
            $linhas[] = 'Condições: '.$proposta->condicoes;
        }

        $documentos = $proposta->atendimento->documentos()
            ->where('situacao', '!=', 'recebido')
            ->pluck('nome');

        if (in_array('documentos', $campos, true) && $documentos->isNotEmpty()) {
            $linhas[] = '';
            $linhas[] = 'Documentos necessários:';

            foreach ($documentos as $documento) {
                $linhas[] = "- {$documento}";
            }
        }

        return implode("\n", $linhas);
    }

    private function linkWhatsApp(Contato $contato, string $texto): string
    {
        $telefone = $contato->telefones->firstWhere('whatsapp', true) ?? $contato->telefonePrincipal();

        if ($telefone === null) {
            throw ValidationException::withMessages(['canal' => "{$contato->nome} não tem telefone cadastrado."]);
        }

        return 'https://wa.me/55'.$telefone->numero.'?text='.rawurlencode($texto);
    }

    private function linkEmail(Contato $contato, string $texto, AtendimentoProposta $proposta): string
    {
        $email = $contato->emailPrincipal();

        if ($email === null) {
            throw ValidationException::withMessages(['canal' => "{$contato->nome} não tem e-mail cadastrado."]);
        }

        return 'mailto:'.$email.'?subject='.rawurlencode("Proposta de honorários (versão {$proposta->versao})").'&body='.rawurlencode($texto);
    }
}

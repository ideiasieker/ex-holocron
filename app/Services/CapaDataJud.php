<?php

namespace App\Services;

use App\Enums\Perfil;
use App\Enums\TipoClasseProcessual;
use App\Models\ClasseProcessual;
use App\Models\Processo;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Dados da capa do processo vindos do DataJud. Área é sempre do escritório e nunca é alterada aqui.
 * Campo vazio é preenchido na hora. Campo já preenchido só muda com aprovação de administrador ou
 * advogado principal: a diferença vira uma pendência, mostrada no processo.
 */
class CapaDataJud
{
    public const TIPO_PENDENCIA = 'datajud_divergencia';

    /** @var array<string, string> campo => rótulo */
    public const ROTULOS = [
        'tribunal' => 'Tribunal',
        'orgao_julgador' => 'Órgão julgador',
        'instancia' => 'Instância',
        'classe_id' => 'Classe',
        'tipo_acao' => 'Tipo de ação',
        'assunto' => 'Assunto',
        'valor_causa' => 'Valor da causa',
        'data_distribuicao' => 'Data de distribuição',
    ];

    /**
     * @param  array<string, mixed>  $dados  o _source do DataJud
     */
    public function aplicar(Processo $processo, array $dados): void
    {
        foreach ($this->novosValores($dados) as $campo => $novo) {
            if ($novo === null || $novo === '') {
                continue;
            }

            $atual = $processo->{$campo};

            if ($atual instanceof \BackedEnum) {
                $atual = $atual->value;
            }

            if (blank($atual)) {
                $processo->{$campo} = $novo;
                $processo->save();

                continue;
            }

            if ($this->iguais($campo, $atual, $novo)) {
                continue;
            }

            $this->pendente($processo, $campo, $atual, $novo);
        }
    }

    /**
     * Aprova a troca de uma pendência e marca a notificação como lida.
     */
    public function aprovar(DatabaseNotification $pendencia): void
    {
        $dados = $pendencia->data;
        $processo = Processo::query()->findOrFail($dados['processo_id']);
        $campo = (string) $dados['campo'];

        $processo->{$campo} = $dados['novo'];
        $processo->save();
        $pendencia->markAsRead();
    }

    public function recusar(DatabaseNotification $pendencia): void
    {
        $pendencia->markAsRead();
    }

    /**
     * Pendências ainda não resolvidas deste processo.
     *
     * @return Collection<int, DatabaseNotification>
     */
    public static function pendentes(Processo $processo): Collection
    {
        return DatabaseNotification::query()
            ->whereNull('read_at')
            ->where('data->tipo', self::TIPO_PENDENCIA)
            ->where('data->processo_id', $processo->id)
            ->latest()
            ->get();
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function novosValores(array $dados): array
    {
        $classe = $this->classe($dados);
        $assunto = $dados['assuntos'][0]['nome'] ?? null;
        $valor = $dados['valorCausa'] ?? null;

        return [
            'tribunal' => $dados['tribunal'] ?? null,
            'orgao_julgador' => $dados['orgaoJulgador']['nome'] ?? null,
            'instancia' => self::instancia($dados['grau'] ?? null),
            'classe_id' => $classe?->id,
            'tipo_acao' => $classe?->nome,
            'assunto' => is_string($assunto) ? $assunto : null,
            'valor_causa' => is_numeric($valor) ? (float) $valor : null,
            'data_distribuicao' => $this->data($dados['dataAjuizamento'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function classe(array $dados): ?ClasseProcessual
    {
        $nome = $dados['classe']['nome'] ?? null;

        if (! is_string($nome) || $nome === '') {
            return null;
        }

        return ClasseProcessual::query()->firstOrCreate(['nome' => mb_substr($nome, 0, 120)], ['tipo' => TipoClasseProcessual::Judicial, 'ativo' => true]);
    }

    /**
     * G1 e G2 viram 1º e 2º grau. Outros valores ficam em branco, sem chute.
     */
    private static function instancia(mixed $grau): ?string
    {
        return match ($grau) {
            'G1' => '1grau',
            'G2' => '2grau',
            default => null,
        };
    }

    private function data(mixed $valor): ?string
    {
        if (! is_string($valor) || $valor === '') {
            return null;
        }

        return preg_match('/^\d{14}$/', $valor) === 1
            ? Carbon::createFromFormat('YmdHis', $valor)->toDateString()
            : Carbon::parse($valor)->toDateString();
    }

    private function iguais(string $campo, mixed $atual, mixed $novo): bool
    {
        return match ($campo) {
            'data_distribuicao' => Carbon::parse($atual)->toDateString() === (string) $novo,
            'valor_causa' => round((float) $atual, 2) === round((float) $novo, 2),
            default => mb_strtolower(trim((string) $atual)) === mb_strtolower(trim((string) $novo)),
        };
    }

    private function pendente(Processo $processo, string $campo, mixed $atual, mixed $novo): void
    {
        $novoTexto = (string) $novo;

        $jaExiste = DatabaseNotification::query()
            ->whereNull('read_at')
            ->where('data->tipo', self::TIPO_PENDENCIA)
            ->where('data->processo_id', $processo->id)
            ->where('data->campo', $campo)
            ->where('data->novo', $novoTexto)
            ->exists();

        if ($jaExiste) {
            return;
        }

        $rotulo = self::ROTULOS[$campo] ?? $campo;
        $destinatarios = User::query()
            ->where('ativo', true)
            ->whereIn('perfil', [Perfil::Administrador, Perfil::AdvogadoPrincipal])
            ->get();

        Notification::send($destinatarios, new Aviso(
            self::TIPO_PENDENCIA,
            'Aprovar troca de '.$rotulo,
            "O DataJud traz outro valor para {$rotulo} do processo {$processo->numero_cnj}. Aprove ou recuse na tela do processo.",
            [
                'processo_id' => $processo->id,
                'campo' => $campo,
                'rotulo' => $rotulo,
                'atual' => (string) $atual,
                'novo' => $novoTexto,
                'link' => route('processos.show', $processo),
            ],
        ));
    }
}

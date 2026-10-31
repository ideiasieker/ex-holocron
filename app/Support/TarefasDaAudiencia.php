<?php

namespace App\Support;

use App\Enums\ModalidadeAudiencia;
use App\Enums\Polo;
use App\Enums\PrioridadeTarefa;
use App\Enums\TipoAudiencia;
use App\Models\Audiencia;
use App\Models\Qualificacao;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tarefas sugeridas conforme o tipo da audiência e o lado do cliente
 * (núcleo D-16; pedido do administrador em 30/10/2026). São sugestões: o
 * usuário escolhe, muda a data e cria. Os prazos citados são os da lei e não
 * substituem o prazo processual, que o advogado lança e confere (D-10).
 */
class TarefasDaAudiencia
{
    /**
     * @return list<array{chave: string, descricao: string, data: Carbon, detalhes: string, prioridade: PrioridadeTarefa}>
     */
    public static function para(Audiencia $audiencia): array
    {
        $data = Carbon::parse($audiencia->data_hora);
        $poloCliente = self::poloDoCliente($audiencia);
        $defendemos = $poloCliente === Polo::Passivo;
        $antes = fn (int $dias): Carbon => self::naoAntesDeHoje(DiasUteis::subtrair($data, $dias));
        $depois = fn (int $dias): Carbon => DiasUteis::somar($data, $dias);
        $sugestoes = [];

        $sugestoes[] = self::item('confirmar', 'Confirmar data, horário e local da audiência com o cliente', $antes(3), PrioridadeTarefa::Alta,
            'Avisar o cliente e quem mais deve comparecer. Na audiência de conciliação, a ausência sem justificativa pode gerar multa de até 2% (art. 334, §8º, CPC).');

        if (in_array($audiencia->modalidade, [ModalidadeAudiencia::Remota, ModalidadeAudiencia::Hibrida], true)) {
            $sugestoes[] = self::item('testar_sala', 'Testar o link da sala virtual com o cliente', $antes(1), PrioridadeTarefa::Media,
                'Conferir câmera, microfone e documento de identificação à mão.');
        }

        switch ($audiencia->tipo) {
            case TipoAudiencia::Conciliacao:
                $sugestoes[] = self::item('proposta_acordo', 'Preparar a proposta de acordo com o cliente', $antes(5), PrioridadeTarefa::Alta,
                    'Combinar com o cliente os limites de valor, parcelas e condições aceitáveis.');
                $sugestoes[] = self::item('representante', 'Conferir quem representa o cliente com poderes para negociar', $antes(5), PrioridadeTarefa::Media,
                    'Procuração ou preposição com poderes para transigir (art. 334, §10, CPC).');

                if ($defendemos) {
                    $sugestoes[] = self::item('contestacao', 'Preparar a contestação', $depois(10), PrioridadeTarefa::Alta,
                        'Sem acordo, o prazo de contestação é de 15 dias úteis contados da audiência (art. 335, I, CPC). Lance o prazo processual no processo.');
                }
                break;

            case TipoAudiencia::Instrucao:
                $sugestoes[] = self::item('rol_testemunhas', 'Conferir o rol de testemunhas no processo', $antes(15), PrioridadeTarefa::Alta,
                    'O rol é apresentado no prazo fixado pelo juiz, de até 15 dias (art. 357, §4º, CPC).');
                $sugestoes[] = self::item('intimar_testemunhas', 'Intimar as testemunhas e juntar o comprovante', $antes(5), PrioridadeTarefa::Alta,
                    'Intimação por carta com aviso de recebimento; a cópia e o comprovante são juntados pelo menos 3 dias antes da audiência (art. 455, §1º, CPC).');
                $sugestoes[] = self::item('roteiro', 'Preparar o roteiro de perguntas e o cliente para o depoimento', $antes(2), PrioridadeTarefa::Media,
                    'Perguntas para as testemunhas e orientação ao cliente sobre o depoimento pessoal.');
                $sugestoes[] = self::item('memoriais', 'Preparar alegações finais ou memoriais', $depois(5), PrioridadeTarefa::Media,
                    'Se o juiz abrir prazo para memoriais escritos, são 15 dias (art. 364, §2º, CPC). Lance o prazo processual se houver.');
                break;

            case TipoAudiencia::Una:
                if ($defendemos) {
                    $sugestoes[] = self::item('defesa', 'Preparar a defesa e os documentos para a audiência', $antes(5), PrioridadeTarefa::Urgente,
                        'Na audiência una trabalhista, a defesa é apresentada na própria audiência (art. 847, CLT); no processo eletrônico, enviada antes.');
                }
                $sugestoes[] = self::item('preposto', 'Providenciar o preposto e a carta de preposição, se o cliente for empresa', $antes(5), PrioridadeTarefa::Alta,
                    'O empregador pode ser representado por preposto que conheça os fatos (art. 843, §1º, CLT).');
                $sugestoes[] = self::item('testemunhas_clt', 'Combinar com as testemunhas', $antes(5), PrioridadeTarefa::Alta,
                    'Até 3 testemunhas por parte, que comparecem independentemente de intimação (arts. 821 e 825, CLT).');
                $sugestoes[] = self::item('razoes_finais', 'Preparar as razões finais', $antes(1), PrioridadeTarefa::Media,
                    'Razões finais orais na própria audiência (art. 850, CLT).');
                break;

            case TipoAudiencia::Julgamento:
                $sugestoes[] = self::item('sustentacao', 'Preparar memoriais ou a sustentação oral', $antes(3), PrioridadeTarefa::Alta,
                    'No tribunal, conferir o prazo de inscrição para a sustentação oral.');
                $sugestoes[] = self::item('recurso', 'Analisar a decisão e avaliar recurso', $depois(2), PrioridadeTarefa::Alta,
                    'Prazos usuais: apelação e demais recursos do CPC, 15 dias úteis (art. 1.003, §5º, CPC); recurso ordinário trabalhista, 8 dias (art. 895, CLT). Lance o prazo processual.');
                break;

            case TipoAudiencia::Oitiva:
                $sugestoes[] = self::item('confirmar_oitiva', 'Confirmar a intimação ou a presença de quem será ouvido', $antes(5), PrioridadeTarefa::Alta,
                    'Testemunha, parte ou perito: conferir a intimação no processo.');
                $sugestoes[] = self::item('perguntas', 'Preparar as perguntas para a oitiva', $antes(2), PrioridadeTarefa::Media, '');
                break;
        }

        return $sugestoes;
    }

    /**
     * Polo do cliente no processo ou caso: o do vínculo de cliente ou, se
     * vazio, o do termo do próprio cliente no registro (como no conflito, D-17a).
     */
    public static function poloDoCliente(Audiencia $audiencia): ?Polo
    {
        [$tabela, $chave, $id] = $audiencia->processo_id !== null
            ? ['processo_contato', 'processo_id', $audiencia->processo_id]
            : ['caso_contato', 'caso_id', $audiencia->caso_id];

        $clientes = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();
        $vinculos = DB::table($tabela)->where($chave, $id)->get();

        foreach ($vinculos->whereIn('qualificacao_id', $clientes) as $vinculoCliente) {
            $polo = $vinculoCliente->polo ?? $vinculos->where('contato_id', $vinculoCliente->contato_id)->whereIn('polo', ['ativo', 'passivo'])->first()?->polo;

            if ($polo !== null) {
                return Polo::tryFrom($polo);
            }
        }

        return null;
    }

    /**
     * @return array{chave: string, descricao: string, data: Carbon, detalhes: string, prioridade: PrioridadeTarefa}
     */
    private static function item(string $chave, string $descricao, Carbon $data, PrioridadeTarefa $prioridade, string $detalhes): array
    {
        return compact('chave', 'descricao', 'data', 'detalhes', 'prioridade');
    }

    private static function naoAntesDeHoje(CarbonInterface $data): Carbon
    {
        return Carbon::parse($data)->isBefore(today()) ? today() : Carbon::parse($data);
    }
}

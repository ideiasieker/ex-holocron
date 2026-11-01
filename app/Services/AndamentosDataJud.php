<?php

namespace App\Services;

use App\Enums\FontePublicacao;
use App\Models\Andamento;
use App\Models\Processo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Grava as movimentações do DataJud como andamentos do processo (linha do tempo).
 * Cada movimentação entra uma vez: quem já existe é atualizado, não duplicado.
 */
class AndamentosDataJud
{
    public function __construct(private DataJud $datajud, private CapaDataJud $capa) {}

    /**
     * @return int quantidade de andamentos criados ou atualizados
     */
    public function sincronizar(Processo $processo): int
    {
        $numero = preg_replace('/\D/', '', (string) $processo->numero_cnj);

        if (strlen($numero) !== 20) {
            throw new LogicException('Este processo não tem número CNJ de 20 dígitos para consultar o DataJud.');
        }

        $dados = $this->datajud->processo($numero);

        if ($dados === null) {
            return 0;
        }

        $this->capa->aplicar($processo, $dados);

        $quantidade = 0;

        foreach ((array) ($dados['movimentos'] ?? []) as $movimento) {
            $idExterno = ($movimento['codigo'] ?? '').'|'.($movimento['dataHora'] ?? '');

            $andamento = Andamento::query()
                ->where('processo_id', $processo->id)
                ->where('id_externo', $idExterno)
                ->first() ?? new Andamento(['processo_id' => $processo->id, 'id_externo' => $idExterno]);

            $andamento->fill([
                'data' => $this->data((string) ($movimento['dataHora'] ?? '')),
                'descricao' => (string) ($movimento['nome'] ?? 'Movimentação'),
                'fonte' => FontePublicacao::Datajud,
                'codigo_movimento' => isset($movimento['codigo']) ? (string) $movimento['codigo'] : null,
                'dados_estruturados' => $movimento,
            ]);
            $andamento->save();
            $quantidade++;
        }

        return $quantidade;
    }

    /**
     * A data do DataJud pode vir compacta (AAAAMMDDHHMMSS) ou em formato ISO.
     */
    private function data(string $dataHora): Carbon
    {
        if (preg_match('/^\d{14}$/', $dataHora) === 1) {
            return Carbon::createFromFormat('YmdHis', $dataHora, 'America/Sao_Paulo');
        }

        return Carbon::parse($dataHora, 'America/Sao_Paulo');
    }
}

<?php

namespace App\Services;

use App\Enums\Perfil;
use App\Models\ConexaoOneDrive;
use App\Models\PastaLiberada;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\User;

/**
 * Quem vê o quê em Arquivos (D60; especificação 8.6):
 * - Administrador e Advogado Principal veem toda a raiz.
 * - Os demais veem a pasta do cliente de cada processo em que estão
 *   associados (automático) e as pastas que o administrador liberou no
 *   cadastro deles. Pastas de processo restrito que o usuário não vê ficam
 *   escondidas para ele (núcleo D-66).
 * - Uma entrada libera tudo dentro dela, exceto quando é pasta-pai de outras
 *   entradas (contêiner, ex.: "N - Novos"): nesse caso só ela aparece e leva
 *   às entradas, sem mostrar as irmãs.
 */
class AcessoArquivos
{
    /**
     * @var array<int, array{ancestrais: array<string, true>, liberam: array<string, true>}>
     */
    private array $mapas = [];

    public function __construct(private OneDrive $onedrive, private PastasOneDrive $pastas) {}

    public function veTudo(User $usuario): bool
    {
        return in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true);
    }

    public function raiz(): ?string
    {
        return ConexaoOneDrive::atual()?->raiz_item_id;
    }

    /**
     * Pastas de entrada do usuário (id => nome): automáticas e liberadas.
     *
     * @return array<string, string>
     */
    public function pastasDoUsuario(User $usuario): array
    {
        $pastas = [];
        $processos = Processo::query()->whereHas('responsaveis', fn ($consulta) => $consulta->whereKey($usuario->id))->get();

        foreach ($processos as $processo) {
            // Todas as pastas do cliente (a atual e as anteriores) e as do processo.
            $cliente = $this->pastas->clienteDoProcesso($processo);
            $doCliente = $cliente ? $this->pastas->pastasDe($cliente) : collect();

            foreach ([...$doCliente, ...$this->pastas->pastasDe($processo)] as $pasta) {
                $pastas[$pasta->item_id] = $pasta->nome;
            }
        }

        foreach (PastaLiberada::query()->where('usuario_id', $usuario->id)->get() as $liberada) {
            $pastas[$liberada->item_id] = $liberada->nome;
        }

        // O mesmo cliente pode ter mais de um cadastro de pasta com o mesmo nome (duplicata do sistema).
        // Mostra uma só por nome, a primeira encontrada; os cadastros não são apagados.
        $vistos = [];
        $pastas = array_filter($pastas, function (string $nome) use (&$vistos): bool {
            $chave = mb_strtolower(trim($nome));
            if (isset($vistos[$chave])) {
                return false;
            }
            $vistos[$chave] = true;

            return true;
        });

        asort($pastas, SORT_NATURAL | SORT_FLAG_CASE);

        return $pastas;
    }

    /**
     * Pastas de processos restritos que o usuário não vê.
     *
     * @return array<string, true>
     */
    public function ocultas(User $usuario): array
    {
        if ($this->veTudo($usuario)) {
            return [];
        }

        $vinculadas = PastaOneDrive::query()->where('referencia_type', 'processo')->get(['referencia_id', 'item_id']);
        $visiveis = Processo::query()->visiveisPara($usuario)->whereIn('id', $vinculadas->pluck('referencia_id'))->pluck('id')->flip();

        return $vinculadas
            ->reject(fn (PastaOneDrive $pasta): bool => $visiveis->has($pasta->referencia_id))
            ->mapWithKeys(fn (PastaOneDrive $pasta): array => [$pasta->item_id => true])
            ->all();
    }

    /**
     * Mensagem específica para o motivo de a pasta não abrir.
     */
    public function motivoSemAcesso(User $usuario, string $itemId): string
    {
        $raiz = $this->raiz();

        if ($raiz === null) {
            return 'O OneDrive do escritório não tem pasta raiz configurada. Escolha a raiz em Configurações › Integrações › OneDrive.';
        }

        if ($this->onedrive->caminho($itemId, $raiz) === null) {
            return 'Esta pasta não está dentro da raiz do OneDrive configurada, ou não foi encontrada no OneDrive.';
        }

        return 'Você não tem acesso a esta pasta. O administrador libera no seu cadastro.';
    }

    /**
     * Caminho que o usuário pode ver até o item: a raiz e, para quem não vê
     * tudo, a partir da primeira pasta de entrada do caminho. Null quando o
     * item não é permitido.
     *
     * @return list<array{id: string, name: string}>|null
     */
    public function caminho(User $usuario, string $itemId): ?array
    {
        $raiz = $this->raiz();

        if ($raiz === null) {
            return null;
        }

        $caminho = $this->onedrive->caminho($itemId, $raiz);

        if ($caminho === null) {
            return null;
        }

        $caminho[0]['name'] = (string) (ConexaoOneDrive::atual()?->raiz_caminho ?: $caminho[0]['name']);

        if ($this->veTudo($usuario)) {
            return $caminho;
        }

        $ocultas = $this->ocultas($usuario);

        foreach ($caminho as $parte) {
            if (isset($ocultas[$parte['id']])) {
                return null;
            }
        }

        if ($itemId === $raiz) {
            return $caminho;
        }

        $mapa = $this->mapaDeAcesso($usuario);
        $entradas = $this->pastasDoUsuario($usuario);

        $inicio = null;
        foreach ($caminho as $posicao => $parte) {
            if (isset($entradas[$parte['id']])) {
                $inicio = $posicao;
                break;
            }
        }

        if ($inicio === null) {
            return null;
        }

        $dentroDeLiberada = false;
        foreach ($caminho as $parte) {
            if (isset($mapa['liberam'][$parte['id']])) {
                $dentroDeLiberada = true;
                break;
            }
        }

        $ultimo = $caminho[count($caminho) - 1]['id'];

        if ($dentroDeLiberada || isset($entradas[$ultimo])) {
            return [$caminho[0], ...array_slice($caminho, $inicio)];
        }

        return null;
    }

    /**
     * O que aparece dentro de uma pasta: na raiz, para quem não vê tudo, só
     * as pastas de entrada; dentro de uma pasta liberada, tudo (menos os
     * processos ocultos); em pasta-pai, só as entradas e o caminho até elas.
     *
     * @return list<array<string, mixed>>
     */
    public function itens(User $usuario, string $pastaId): array
    {
        if ($pastaId === $this->raiz() && ! $this->veTudo($usuario)) {
            $itens = [];

            foreach ($this->pastasDoUsuario($usuario) as $id => $nome) {
                $itens[] = ['id' => $id, 'name' => $nome, 'folder' => ['childCount' => 1]];
            }

            return $itens;
        }

        $ocultas = $this->ocultas($usuario);
        $filhos = array_values(array_filter($this->onedrive->filhos($pastaId), fn (array $item): bool => ! isset($ocultas[$item['id']])));

        if ($this->veTudo($usuario) || $this->dentroDeLiberada($usuario, $pastaId)) {
            return $filhos;
        }

        $mapa = $this->mapaDeAcesso($usuario);
        $entradas = $this->pastasDoUsuario($usuario);

        return array_values(array_filter($filhos, fn (array $item): bool => isset($entradas[$item['id']]) || isset($mapa['ancestrais'][$item['id']])));
    }

    private function dentroDeLiberada(User $usuario, string $pastaId): bool
    {
        $raiz = $this->raiz();

        if ($raiz === null) {
            return false;
        }

        $caminho = $this->onedrive->caminho($pastaId, $raiz) ?? [];
        $liberam = $this->mapaDeAcesso($usuario)['liberam'];

        foreach ($caminho as $parte) {
            if (isset($liberam[$parte['id']])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ancestrais (caminhos até as entradas) e pastas que liberam tudo dentro delas.
     * Libera: as liberadas pelo administrador e as entradas que não contêm outra entrada.
     *
     * @return array{ancestrais: array<string, true>, liberam: array<string, true>}
     */
    private function mapaDeAcesso(User $usuario): array
    {
        if (isset($this->mapas[$usuario->id])) {
            return $this->mapas[$usuario->id];
        }

        $raiz = $this->raiz();
        $entradas = array_keys($this->pastasDoUsuario($usuario));
        $ancestrais = [];
        $contenedoras = [];

        foreach ($entradas as $entrada) {
            $caminho = $raiz === null ? [] : ($this->onedrive->caminho($entrada, $raiz) ?? []);

            foreach ($caminho as $parte) {
                $ancestrais[$parte['id']] = true;

                if ($parte['id'] !== $entrada && in_array($parte['id'], $entradas, true)) {
                    $contenedoras[$parte['id']] = true;
                }
            }
        }

        $liberam = array_fill_keys(PastaLiberada::query()->where('usuario_id', $usuario->id)->pluck('item_id')->all(), true);

        foreach ($entradas as $entrada) {
            if (! isset($contenedoras[$entrada])) {
                $liberam[$entrada] = true;
            }
        }

        return $this->mapas[$usuario->id] = ['ancestrais' => $ancestrais, 'liberam' => $liberam];
    }
}

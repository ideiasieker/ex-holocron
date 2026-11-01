<?php

namespace Tests\Feature;

use App\Enums\DirecaoEmail;
use App\Models\CaixaEmail;
use App\Models\EmailSincronizado;
use App\Models\EnderecoEmail;
use App\Models\User;
use App\Services\Email\ClienteImap;
use App\Services\Email\SincronizacaoEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SincronizacaoEmailTest extends TestCase
{
    use RefreshDatabase;

    private function mensagem(int $uid, string $messageId, string $para, array $extra = []): array
    {
        return array_merge([
            'uid' => $uid,
            'message_id' => $messageId,
            'in_reply_to' => null,
            'references' => [],
            'assunto' => 'Assunto '.$uid,
            'remetente' => 'cliente@exemplo.com',
            'destinatarios' => [$para],
            'copias' => [],
            'data' => '2026-11-01 10:00:00',
            'texto' => 'Corpo do e-mail '.$uid,
            'html' => null,
            'anexos' => [],
        ], $extra);
    }

    private function clienteFalso(array $mensagens): void
    {
        $this->app->instance(ClienteImap::class, new class($mensagens) extends ClienteImap
        {
            public function __construct(private array $mensagens) {}

            public function novasMensagens(CaixaEmail $caixa): array
            {
                return array_values(array_filter($this->mensagens, fn (array $m) => $m['uid'] > ($caixa->ultimo_uid ?? 0)));
            }
        });
    }

    private function caixa(): CaixaEmail
    {
        return CaixaEmail::query()->create([
            'nome' => 'Contato', 'endereco' => 'contato@djuric.test', 'imap_servidor' => 'imap.test', 'imap_porta' => 993,
            'seguranca' => 'ssl', 'login' => 'contato@djuric.test', 'senha' => 'senha-de-teste', 'ativo' => true,
        ]);
    }

    public function test_grava_o_email_no_alias_do_usuario_e_nao_repete(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $caixa = $this->caixa();
        EnderecoEmail::query()->create(['caixa_id' => $caixa->id, 'endereco' => 'ana@djuric.test', 'usuario_id' => $ana->id]);
        $this->clienteFalso([$this->mensagem(1, 'm1@x', 'ana@djuric.test')]);

        $this->assertSame(1, app(SincronizacaoEmail::class)->sincronizarCaixa($caixa));

        $email = EmailSincronizado::query()->sole();
        $this->assertSame($ana->id, $email->usuario_id);
        $this->assertSame(DirecaoEmail::Recebido, $email->direcao);
        $this->assertSame('m1@x', $email->message_id);
        $this->assertSame(1, $caixa->fresh()->ultimo_uid);

        // Segunda busca: nada novo, nada duplicado.
        $this->assertSame(0, app(SincronizacaoEmail::class)->sincronizarCaixa($caixa->fresh()));
        $this->assertSame(1, EmailSincronizado::query()->count());
    }

    public function test_email_sem_alias_cadastrado_fica_sem_usuario(): void
    {
        $caixa = $this->caixa();
        $this->clienteFalso([$this->mensagem(1, 'm1@x', 'desconhecido@djuric.test')]);

        app(SincronizacaoEmail::class)->sincronizarCaixa($caixa);

        $email = EmailSincronizado::query()->sole();
        $this->assertNull($email->usuario_id);
        $this->assertNull($email->endereco_id);
    }

    public function test_respostas_da_mesma_conversa_ficam_agrupadas(): void
    {
        $caixa = $this->caixa();
        $this->clienteFalso([
            $this->mensagem(1, 'a@x', 'contato@djuric.test'),
            $this->mensagem(2, 'b@x', 'contato@djuric.test', ['in_reply_to' => 'a@x', 'references' => ['a@x']]),
        ]);

        app(SincronizacaoEmail::class)->sincronizarCaixa($caixa);

        $conversas = EmailSincronizado::query()->pluck('conversa')->unique();
        $this->assertCount(1, $conversas);
    }

    public function test_erro_de_conexao_fica_registrado_sem_derrubar_a_busca(): void
    {
        $caixa = $this->caixa();
        $this->app->instance(ClienteImap::class, new class extends ClienteImap
        {
            public function novasMensagens(CaixaEmail $caixa): array
            {
                throw new RuntimeException('Servidor indisponível');
            }
        });

        $this->assertSame(0, app(SincronizacaoEmail::class)->sincronizarCaixa($caixa));
        $this->assertSame('Servidor indisponível', $caixa->fresh()->ultimo_erro);
    }
}

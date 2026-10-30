<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\DirecaoEmail;
use App\Enums\MotivoAcesso;
use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\SituacaoSolicitacao;
use App\Models\CaixaEmail;
use App\Models\Contato;
use App\Models\EmailSincronizado;
use App\Models\Equipe;
use App\Models\LogAuditoria;
use App\Models\MensagemInterna;
use App\Models\Processo;
use App\Models\RegistroAcesso;
use App\Models\User;
use App\Services\Emails;
use App\Services\ExclusoesDefinitivas;
use App\Services\RegistrosAcesso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Tests\TestCase;

class SuporteTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->create();
        $this->advogado = User::factory()->create(['perfil' => Perfil::Advogado]);
    }

    public function test_exclusao_definitiva_direta_e_recusada(): void
    {
        $contato = Contato::factory()->create();

        $this->expectException(LogicException::class);

        $contato->forceDelete();
    }

    public function test_exclusao_definitiva_so_com_aprovacao_do_administrador(): void
    {
        $contato = Contato::factory()->create(['nome' => 'Cadastro Duplicado']);
        $exclusoes = app(ExclusoesDefinitivas::class);

        $solicitacao = $exclusoes->solicitar($contato, 'Cadastro em duplicidade.', $this->advogado);
        $this->assertSame('Cadastro Duplicado', $solicitacao->dados_registro['nome']);
        $this->assertSame('contato', $solicitacao->referencia_type);

        try {
            $exclusoes->solicitar($contato, 'De novo.', $this->advogado);
            $this->fail('Dois pedidos pendentes para o mesmo registro.');
        } catch (LogicException) {
        }

        try {
            $exclusoes->decidir($solicitacao, true, User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]));
            $this->fail('Advogado Principal aprovou exclusão definitiva.');
        } catch (AuthorizationException) {
        }

        $exclusoes->decidir($solicitacao, true, $this->administrador, 'Conferido.');

        $this->assertNull(Contato::withTrashed()->find($contato->id));
        $this->assertSame(SituacaoSolicitacao::Aprovada, $solicitacao->fresh()->situacao);
        $this->assertTrue(LogAuditoria::query()->where('acao', AcaoAuditoria::Aprovar)->where('entidade', 'solicitacoes_exclusao')->exists());
        $this->assertTrue(LogAuditoria::query()->where('acao', AcaoAuditoria::Excluir)->where('entidade', 'contatos')->where('entidade_id', $contato->id)->exists());
    }

    public function test_exclusao_definitiva_recusada_mantem_o_registro(): void
    {
        $contato = Contato::factory()->create();
        $contato->excluir('Lixo');
        $exclusoes = app(ExclusoesDefinitivas::class);

        $solicitacao = $exclusoes->solicitar(Contato::withTrashed()->find($contato->id), 'Apagar de vez.', $this->advogado);
        $exclusoes->decidir($solicitacao, false, $this->administrador, 'Manter histórico.');

        $this->assertNotNull(Contato::withTrashed()->find($contato->id));
        $this->assertSame(SituacaoSolicitacao::Recusada, $solicitacao->fresh()->situacao);
    }

    public function test_so_administrador_restaura_registro_excluido(): void
    {
        $contato = Contato::factory()->create();
        $contato->excluir('Engano');

        $this->actingAs($this->advogado);

        try {
            Contato::withTrashed()->find($contato->id)->restore();
            $this->fail('Advogado restaurou registro.');
        } catch (AuthorizationException) {
            $this->assertSoftDeleted($contato);
        }

        $this->actingAs($this->administrador);
        Contato::withTrashed()->find($contato->id)->restore();

        $this->assertNotSoftDeleted($contato);
    }

    public function test_processo_privado_so_para_quem_pode_e_cada_acesso_e_registrado(): void
    {
        $processo = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Privado]);
        $processo->responsaveis()->attach($this->advogado->id);
        $outro = User::factory()->create(['perfil' => Perfil::Advogado]);
        $principal = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $acessos = app(RegistrosAcesso::class);

        $this->assertTrue(Gate::forUser($this->advogado)->allows('ver-registro', $processo));
        $this->assertTrue(Gate::forUser($principal)->allows('ver-registro', $processo));
        $this->assertFalse(Gate::forUser($outro)->allows('ver-registro', $processo));

        $acessos->abrir($processo, $this->advogado);

        $registro = RegistroAcesso::query()->sole();
        $this->assertSame(MotivoAcesso::ProcessoPrivado, $registro->motivo);
        $this->assertSame($this->advogado->id, $registro->usuario_id);
        $this->assertTrue(LogAuditoria::query()->where('acao', AcaoAuditoria::VisualizarSigiloso)->where('entidade_id', $processo->id)->exists());

        $this->expectException(AuthorizationException::class);

        $acessos->abrir($processo, $outro);
    }

    public function test_processo_por_equipe_e_segredo_de_justica(): void
    {
        $membro = User::factory()->create(['perfil' => Perfil::Estagiario]);
        $equipe = Equipe::factory()->create();
        $equipe->usuarios()->attach($membro->id);

        $daEquipe = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Equipe, 'equipe_id' => $equipe->id]);
        $sigiloso = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Equipe, 'equipe_id' => $equipe->id, 'segredo_justica' => true]);
        $publico = Processo::factory()->create();

        $this->assertTrue(Gate::forUser($membro)->allows('ver-registro', $daEquipe));
        $this->assertFalse(Gate::forUser($membro)->allows('ver-registro', $sigiloso));
        $this->assertTrue(Gate::forUser($this->advogado)->allows('ver-registro', $publico));

        app(RegistrosAcesso::class)->abrir($publico, $this->advogado);
        $this->assertSame(0, RegistroAcesso::query()->count());
    }

    public function test_registro_de_acesso_e_imutavel(): void
    {
        $processo = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Privado]);
        app(RegistrosAcesso::class)->abrir($processo, $this->administrador);

        $this->expectException(LogicException::class);

        RegistroAcesso::query()->sole()->delete();
    }

    private function email(User $dono, array $dados = []): EmailSincronizado
    {
        $caixa = CaixaEmail::query()->firstOrCreate(['endereco' => 'contato@djuric.test'], ['nome' => 'Contato', 'senha' => 'segredo']);

        return EmailSincronizado::create([
            'caixa_id' => $caixa->id,
            'usuario_id' => $dono->id,
            'direcao' => DirecaoEmail::Recebido,
            'message_id' => '<'.uniqid().'@cliente.test>',
            'assunto' => 'Andamento do processo',
            'remetente' => 'cliente@cliente.test',
            'destinatarios' => ['advogado@djuric.test'],
            'corpo_texto' => 'Bom dia.',
            'data_email' => now(),
            ...$dados,
        ]);
    }

    public function test_cada_usuario_ve_so_os_proprios_emails_e_o_administrador_ve_todos_com_registro(): void
    {
        $email = $this->email($this->advogado);
        $outro = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);

        $this->assertTrue(Gate::forUser($this->advogado)->allows('ver-registro', $email));
        $this->assertFalse(Gate::forUser($outro)->allows('ver-registro', $email));
        $this->assertTrue(Gate::forUser($this->administrador)->allows('ver-registro', $email));

        app(RegistrosAcesso::class)->abrir($email, $this->advogado);
        $this->assertSame(0, RegistroAcesso::query()->count());

        app(RegistrosAcesso::class)->abrir($email, $this->administrador);
        $this->assertSame(MotivoAcesso::EmailAlheio, RegistroAcesso::query()->sole()->motivo);
        $this->assertTrue(LogAuditoria::query()->where('acao', AcaoAuditoria::VisualizarEmailAlheio)->where('usuario_id', $this->administrador->id)->exists());
    }

    public function test_senha_da_caixa_fica_criptografada_e_fora_da_auditoria(): void
    {
        $caixa = CaixaEmail::create(['nome' => 'Geral', 'endereco' => 'geral@djuric.test', 'senha' => 'senha-imap']);

        $this->assertNotSame('senha-imap', $caixa->getConnection()->table('caixas_email')->where('id', $caixa->id)->value('senha'));
        $registro = LogAuditoria::query()->where('entidade', 'caixas_email')->where('entidade_id', $caixa->id)->sole();
        $this->assertArrayNotHasKey('senha', $registro->dados_depois);
    }

    public function test_respostas_ficam_na_mesma_conversa_e_message_id_nao_repete(): void
    {
        $original = $this->email($this->advogado, ['message_id' => '<a1@cliente.test>']);
        $resposta = $this->email($this->advogado, ['message_id' => '<a2@djuric.test>', 'in_reply_to' => '<a1@cliente.test>', 'direcao' => DirecaoEmail::Enviado]);

        $this->assertSame($original->conversa, $resposta->conversa);

        $this->expectException(QueryException::class);

        $this->email($this->advogado, ['message_id' => '<a1@cliente.test>']);
    }

    public function test_numero_cnj_no_email_vira_sugestao_e_so_o_usuario_vincula(): void
    {
        $processo = Processo::factory()->create();
        $email = $this->email($this->advogado, ['corpo_texto' => 'Sobre o processo '.$processo->numeroCnjFormatado().', segue documento.']);
        $emails = app(Emails::class);

        $sugerido = $emails->sugerirProcesso($email);

        $this->assertTrue($sugerido->is($processo));
        $email->refresh();
        $this->assertSame($processo->id, $email->processo_sugerido_id);
        $this->assertNull($email->processo_id);

        $emails->vincularProcesso($email, $processo, $this->advogado);
        $this->assertSame($processo->id, $email->fresh()->processo_id);
    }

    public function test_mensagem_interna_vinculada_a_processo_e_visivel_aos_envolvidos(): void
    {
        $destinatario = User::factory()->create();
        $estranho = User::factory()->create();
        $mensagem = MensagemInterna::create([
            'remetente_id' => $this->advogado->id,
            'corpo' => 'Pode revisar a petição?',
            'processo_id' => Processo::factory()->create()->id,
        ]);
        $mensagem->destinatarios()->attach($destinatario->id);

        $this->assertTrue($mensagem->visivelPara($destinatario));
        $this->assertTrue($mensagem->visivelPara($this->administrador));
        $this->assertFalse($mensagem->visivelPara($estranho));
    }

    public function test_marcacao_de_processo_importante_e_individual(): void
    {
        $processo = Processo::factory()->create();
        $processo->marcadoComoImportantePor()->attach($this->advogado->id);

        $this->assertTrue($processo->marcadoComoImportantePor()->get()->contains($this->advogado));
        $this->assertFalse($processo->marcadoComoImportantePor()->get()->contains($this->administrador));
    }
}

<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Enums\ModalidadeAtendimento;
use App\Enums\Perfil;
use App\Enums\ResultadoAtendimento;
use App\Enums\SituacaoDocumentoSolicitado;
use App\Enums\TipoHonorario;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\Contato;
use App\Models\ContatoTelefone;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Atendimentos;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Fase 3, bloco B1: lista, registro e ficha do atendimento (núcleo D-77 a D-89).
 */
class AtendimentoTelasTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    private Contato $maria;

    private Contato $jose;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->maria = Contato::factory()->create(['nome' => 'Maria Conceição']);
        $this->jose = Contato::factory()->create(['nome' => 'José Pereira']);
        ContatoTelefone::query()->create(['contato_id' => $this->maria->id, 'numero' => '21998765432', 'whatsapp' => true, 'principal' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosValidos(array $extra = []): array
    {
        return [
            'realizado_em' => '2026-10-29T14:30',
            'modalidade' => 'presencial',
            'descricao' => 'Cliente relata demissão sem pagamento das verbas rescisórias.',
            'contatos' => [$this->maria->id, $this->jose->id],
            'contato_principal' => $this->jose->id,
            'responsaveis' => [$this->advogado->id],
            ...$extra,
        ];
    }

    private function atendimento(): Atendimento
    {
        $atendimento = Atendimento::factory()->create();
        $atendimento->contatos()->attach($this->maria->id, ['principal' => true]);
        $atendimento->responsaveis()->attach($this->advogado->id);

        return $atendimento;
    }

    public function test_documentos_e_registro_preenchidos_no_cadastro_entram_com_o_atendimento(): void
    {
        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dadosValidos([
            'documentos' => ['RG e CPF', '', 'Comprovante de residência'],
            'registro' => 'Cliente trouxe os documentos na próxima semana.',
        ]))->assertRedirect();

        $atendimento = Atendimento::query()->latest('id')->firstOrFail();
        $this->assertSame(['RG e CPF', 'Comprovante de residência'], $atendimento->documentos->pluck('nome')->all());
        $this->assertSame('Cliente trouxe os documentos na próxima semana.', $atendimento->registros->first()->texto);
    }

    public function test_proposta_e_tarefa_preenchidas_no_cadastro_entram_com_o_atendimento(): void
    {
        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dadosValidos([
            'proposta_tipo_honorario' => 'consulta',
            'proposta_valor' => '1.500,00',
            'proposta_forma_pagamento' => 'Pix',
            'proposta_condicoes' => 'Pagamento à vista.',
            'tarefa_descricao' => 'Enviar proposta ao cliente',
            'tarefa_data' => today()->addDays(3)->toDateString(),
            'tarefa_responsaveis' => [$this->advogado->id],
            'tarefa_detalhes' => 'Ligar antes.',
        ]))->assertRedirect();

        $atendimento = Atendimento::query()->latest('id')->firstOrFail();
        $this->assertCount(1, $atendimento->propostas);
        $this->assertSame('1500.00', (string) $atendimento->propostas->first()->valor);
        $this->assertSame(1, Tarefa::query()->where('descricao', 'Enviar proposta ao cliente')->count());
    }

    public function test_tarefa_sem_responsavel_no_cadastro_nao_salva_e_mostra_erro(): void
    {
        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dadosValidos([
            'tarefa_descricao' => 'Sem responsável',
            'tarefa_data' => today()->addDay()->toDateString(),
        ]))->assertSessionHasErrors(['tarefa_responsaveis']);

        $this->assertSame(0, Atendimento::query()->count());
    }

    public function test_registra_atendimento_com_varios_contatos_e_sugere_tarefa(): void
    {
        $resposta = $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dadosValidos());

        $atendimento = Atendimento::query()->sole();
        $resposta->assertRedirect(route('atendimentos.show', $atendimento))->assertSessionHas('sugerir_tarefa', true);

        $this->assertSame('2026-10-29 14:30', $atendimento->realizado_em->format('Y-m-d H:i'));
        $this->assertTrue($atendimento->contatoPrincipal()->is($this->jose));
        $this->assertCount(2, $atendimento->contatos);
        $this->assertTrue($atendimento->responsaveis->first()->is($this->advogado));
        $this->assertSame('cliente relata demissao sem pagamento das verbas rescisorias.', $atendimento->descricao_busca);

        // Tarefa sugerida (D-81): só existe se o usuário confirmar.
        $this->assertSame(0, Tarefa::query()->count());
        $this->actingAs($this->advogado)->get(route('atendimentos.show', $atendimento))->assertOk();
    }

    public function test_atendimento_exige_contato_e_responsavel(): void
    {
        $this->actingAs($this->advogado)
            ->post(route('atendimentos.store'), $this->dadosValidos(['contatos' => [], 'responsaveis' => []]))
            ->assertSessionHasErrors(['contatos', 'responsaveis']);

        $this->actingAs($this->advogado)
            ->post(route('atendimentos.store'), $this->dadosValidos(['contato_principal' => 999999]))
            ->assertSessionHasErrors('contato_principal');

        $this->assertSame(0, Atendimento::query()->count());
    }

    public function test_tarefa_sugerida_fica_ligada_ao_atendimento(): void
    {
        $atendimento = $this->atendimento();

        $this->actingAs($this->advogado)->post(route('atendimentos.tarefas.store', $atendimento), [
            'descricao' => 'Retorno do atendimento',
            'data' => today()->addDays(3)->toDateString(),
            'responsaveis' => [$this->advogado->id],
        ])->assertRedirect();

        $tarefa = Tarefa::query()->sole();
        $this->assertTrue($tarefa->atendimento->is($atendimento));
        $this->assertSame(ListaTarefa::NOME_UNICA, $tarefa->lista->nome);
        $this->assertTrue($tarefa->responsaveis->first()->is($this->advogado));
    }

    public function test_proposta_versionada_envio_e_aceite_abrem_o_processo(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $atendimento = $this->atendimento();
        $atendimento->update(['area_id' => Area::factory()->create()->id]);
        $atendimento->documentos()->create(['nome' => 'RG', 'situacao' => SituacaoDocumentoSolicitado::Solicitado]);

        $this->actingAs($this->advogado)->post(route('atendimentos.propostas.store', $atendimento), [
            'tipo_honorario' => 'inicial', 'valor' => '1.500', 'forma_pagamento' => 'Pix',
        ])->assertRedirect();
        $this->actingAs($this->advogado)->post(route('atendimentos.propostas.store', $atendimento), [
            'tipo_honorario' => 'inicial', 'valor' => '2.000,50', 'condicoes' => 'Entrada e 4 parcelas.',
        ])->assertRedirect();

        $versoes = $atendimento->propostas()->get();
        $this->assertCount(1, $versoes, 'Proposta única: a segunda gravação atualiza a mesma.');
        $this->assertSame([1], $versoes->pluck('versao')->all());

        $this->assertSame('2000.50', $versoes[0]->valor);

        // Envio por WhatsApp: registra e abre o wa.me com o texto pronto (D-83).
        $resposta = $this->actingAs($this->advogado)->post(route('atendimentos.propostas.enviar', [$atendimento, $versoes[0]]), [
            'canal' => 'whatsapp', 'campos' => ['honorarios', 'documentos'],
        ]);
        $link = $resposta->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/5521998765432?text=', $link);
        $this->assertStringContainsString(rawurlencode('R$ 2.000,50'), $link);
        $this->assertStringContainsString(rawurlencode('- RG'), $link);
        $this->assertStringNotContainsString(rawurlencode('Entrada e 4 parcelas.'), $link);
        $this->assertSame('whatsapp', $versoes[0]->fresh()->canal_envio);
        $this->assertNotNull($versoes[0]->fresh()->enviada_em);
        $this->assertStringContainsString('Proposta enviada por WhatsApp', $atendimento->registros()->first()->texto);

        // Aceite: processo na etapa Fazer com a tarefa Inicial e resultado "processo aberto" (D-87).
        $this->actingAs($this->advogado)->post(route('atendimentos.propostas.aceitar', [$atendimento, $versoes[0]]))->assertRedirect();

        $processo = Processo::query()->sole();
        $this->assertSame(EtapaProcesso::Fazer, $processo->etapa);
        $this->assertSame(ResultadoAtendimento::CasoAberto, $atendimento->fresh()->resultado);
        $this->assertSame(1, Tarefa::query()->where('processo_id', $processo->id)->count());

        // Depois do aceite: sem novo aceite e sem nova versão.
        $this->actingAs($this->advogado)->post(route('atendimentos.propostas.aceitar', [$atendimento, $versoes[0]]))->assertSessionHasErrors('aceite');
        $this->actingAs($this->advogado)->post(route('atendimentos.propostas.store', $atendimento), [
            'tipo_honorario' => 'inicial', 'valor' => '100',
        ])->assertSessionHasErrors('valor', null, 'proposta');
        $this->assertSame(1, Processo::query()->count());
        $this->assertSame(1, AtendimentoProposta::query()->count());
    }

    public function test_envio_sem_email_mostra_erro(): void
    {
        $atendimento = $this->atendimento();
        $proposta = $atendimento->propostas()->create(['versao' => 1, 'tipo_honorario' => TipoHonorario::Consulta, 'valor' => 300]);

        $this->actingAs($this->advogado)
            ->post(route('atendimentos.propostas.enviar', [$atendimento, $proposta]), ['canal' => 'email', 'campos' => ['honorarios']])
            ->assertSessionHasErrors('canal');

        $this->assertNull($proposta->fresh()->enviada_em);
    }

    public function test_proposta_de_outro_atendimento_nao_e_aceita(): void
    {
        $atendimento = $this->atendimento();
        $outro = $this->atendimento();
        $proposta = $outro->propostas()->create(['versao' => 1, 'tipo_honorario' => TipoHonorario::Consulta, 'valor' => 300]);

        $this->actingAs($this->advogado)
            ->post(route('atendimentos.propostas.aceitar', [$atendimento, $proposta]))
            ->assertNotFound();
    }

    public function test_documentos_pedidos_e_registros_adicionais(): void
    {
        $atendimento = $this->atendimento();

        $this->actingAs($this->advogado)->post(route('atendimentos.documentos.store', $atendimento), ['nome' => 'Comprovante de residência']);
        $documento = $atendimento->documentos()->sole();
        $this->assertSame(SituacaoDocumentoSolicitado::Solicitado, $documento->situacao);

        $this->actingAs($this->advogado)->patch(route('atendimentos.documentos.update', [$atendimento, $documento]), ['situacao' => 'recebido']);
        $this->assertSame(SituacaoDocumentoSolicitado::Recebido, $documento->fresh()->situacao);

        $this->actingAs($this->advogado)->delete(route('atendimentos.documentos.destroy', [$atendimento, $documento]));
        $this->assertSoftDeleted($documento);

        $this->actingAs($this->advogado)->post(route('atendimentos.registros.store', $atendimento), ['texto' => 'Cliente ligou pedindo prazo.']);
        $registro = $atendimento->registros()->sole();
        $this->assertTrue($registro->autor->is($this->advogado));
    }

    public function test_aviso_de_gravacao_pendente_depois_de_dois_dias_uteis(): void
    {
        // Quinta-feira, 05/11/2026, às 10h: o aviso vem na segunda, 09/11, às 10h.
        Carbon::setTestNow('2026-11-05 10:00:00');
        $atendimento = $this->atendimento();
        $atendimento->update(['modalidade' => ModalidadeAtendimento::Virtual, 'realizado_em' => now()]);
        $presencial = $this->atendimento();
        $presencial->update(['realizado_em' => now()]);
        $servico = app(Atendimentos::class);

        Carbon::setTestNow('2026-11-07 11:00:00'); // sábado
        $this->assertSame(0, $servico->avisarGravacoesPendentes());

        Carbon::setTestNow('2026-11-09 09:59:00');
        $this->assertSame(0, $servico->avisarGravacoesPendentes());

        Carbon::setTestNow('2026-11-09 10:00:00');
        $this->assertSame(1, $servico->avisarGravacoesPendentes());
        $this->assertSame(0, $servico->avisarGravacoesPendentes());

        $aviso = $this->administrador->notifications()->sole();
        $this->assertSame(Atendimentos::AVISO_GRAVACAO, $aviso->data['tipo']);
        $this->assertSame(0, $this->advogado->notifications()->count());

        // Com o link da gravação, o aviso sai dos não lidos.
        $this->actingAs($this->advogado)->put(route('atendimentos.update', $atendimento), $this->dadosValidos([
            'modalidade' => 'virtual',
            'link_gravacao' => 'https://drive.google.com/gravacao',
            'contatos' => [$this->maria->id],
            'contato_principal' => $this->maria->id,
        ]))->assertRedirect();
        $this->assertNotNull(DatabaseNotification::query()->sole()->read_at);

        Carbon::setTestNow();
    }

    public function test_lista_busca_por_contato_ou_assunto_sem_acento(): void
    {
        $atendimento = $this->atendimento();
        $outro = Atendimento::factory()->create(['descricao' => 'Revisão de aposentadoria.']);
        $outro->contatos()->attach($this->jose->id, ['principal' => true]);

        $this->actingAs($this->advogado)->get(route('atendimentos.index', ['q' => 'conceicao']))
            ->assertOk()->assertSee(route('atendimentos.show', $atendimento))->assertDontSee(route('atendimentos.show', $outro));

        $this->actingAs($this->advogado)->get(route('atendimentos.index', ['q' => 'revisao']))
            ->assertOk()->assertSee(route('atendimentos.show', $outro))->assertDontSee(route('atendimentos.show', $atendimento));
    }

    public function test_exclusao_so_com_permissao_e_motivo(): void
    {
        $atendimento = $this->atendimento();

        $this->actingAs($this->advogado)->delete(route('atendimentos.destroy', $atendimento), ['motivo' => 'Duplicado'])->assertForbidden();
        $this->actingAs($this->administrador)->delete(route('atendimentos.destroy', $atendimento))->assertSessionHasErrors('motivo');
        $this->actingAs($this->administrador)->delete(route('atendimentos.destroy', $atendimento), ['motivo' => 'Duplicado'])->assertRedirect(route('atendimentos.index'));

        $this->assertSoftDeleted($atendimento);
    }

    public function test_telas_abrem(): void
    {
        $atendimento = $this->atendimento();
        $atendimento->propostas()->create(['versao' => 1, 'tipo_honorario' => TipoHonorario::Hora, 'valor' => 400]);

        $this->actingAs($this->advogado)->get(route('atendimentos.index'))->assertOk();
        $this->actingAs($this->advogado)->get(route('atendimentos.create', ['contato' => $this->maria->codigo_publico]))->assertOk()->assertSee('Maria Conceição');
        $this->actingAs($this->advogado)->get(route('atendimentos.edit', $atendimento))->assertOk();
        $this->actingAs($this->advogado)->get(route('atendimentos.show', $atendimento).'?aba=proposta')->assertOk()->assertSee('Versão 1');
        $this->actingAs($this->advogado)->get(route('contatos.show', $this->maria))->assertOk()->assertSee(route('atendimentos.show', $atendimento));
    }
}

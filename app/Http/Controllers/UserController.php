<?php

namespace App\Http\Controllers;

use App\Lib\Repositories\CursoRepository;
use App\Models\Curso;
use App\Models\Fio\Atribuicaoalunoprova;
use App\Models\Fio\Avaliacaoaluno;
use App\Models\Fio\Pagamento;
use App\Models\Fio\Actividadesistema;
use App\Models\Inscricaoadvogado;
use App\Models\Platform\Advogado;
use App\Models\Registoentrada;
use Hash;
use Illuminate\Http\Request;
use App\Lib\Traits\UserTrait;
use App\Models\AdminInstituicao;
use App\Models\Candidato;
use App\Models\Candidatura;
use App\Models\CoordenadorCurso;
use App\Models\Fio\Candidaturaformacao;
use App\Models\Fio\Aluno;
use App\Models\Fio\Turma;
use App\Models\Fio\Formacao;
use App\Models\Fio\Alunoformacao;
use App\Models\Enoaa\Pessoa;
use App\Models\Provincia;
use App\Models\ResponsavelTurma;
use App\Http\Controllers\ActividadesistemaController;
use App\Http\Controllers\ProxyPayController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class UserController extends Controller
{

    public function encaminha_inscricao()
    {

        $inscricaos = Registoentrada::where('tipo_processo_id', 3)
            ->where('encaminhado', 'Não')
            ->get();

        // dd($inscricaos);

        foreach ($inscricaos as $registo) {

            $registo->encaminhado = 'Área Técnica';
            $registo->estado = 'pendente';
            $registo->save();
            // regista actividade no sistema
            ActividadesistemaController::inserir(4055, "Encaminhou o processo para $registo->encaminhado", 'registo-entrada', $registo->id);

        }

    }

    public function register_member()
    {

        return view('auth.inscricao');

    }


    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */

    public function updateSenha(Request $request)
    {

        $usuario = User::find(Auth::user()->id);

        // verificação da senha
        if (strlen($request->nova_senha) >= 6) {

            $usuario->password = Hash::make($request->nova_senha);
            $usuario->save();

            // gerar historico
            ActividadesistemaController::inserir(Auth::id(), "Alterou a sua senha de acesso ao sistema", 'user', Auth::id());

            return 'sucesso';
        } else {
            return 'seguranca';
        }

    }

    public function insertAdmin()
    {
        $pessoa = PessoaController::inserirPessoa('Nganzadi Nsimba Pedro', '005691422BO048', 'nganzadipedro.emp@gmail.com', 'Bilhete de Identidade', 'Masculino', '941451449', null);
        $usuario = User::create([
            'primeiro_acesso' => 'Sim',
            'ativo' => 'Sim',
            'password' => md5('EN' . $pessoa->id . 'OAA'),
            'permission_id' => 1,
            'pessoa_id' => $pessoa->id
        ]);

        $usuario->hash = md5($usuario->id . $usuario->password);
        $usuario->save();
        return $usuario;
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    public function destroy($id)
    {
        //
    }

    public function resolve_cedulas_entregues()
    {

        // processos que ainda não peguei o relacionamento
        $res = Inscricaoadvogado::where('cedula_disponivel', 'Sim')
            ->where('estado', 'aguarda cerimonia')
            ->whereNull('advogado_id')
            ->get();

        // processos que já peguei o relacionamento
        $res = Inscricaoadvogado::where('cedula_disponivel', 'Sim')
            ->where('estado', 'aguarda cerimonia')
            ->whereNotNull('advogado_id')
            ->get();

        foreach ($res as $inscricao) {

            $advogado = Registoentrada::where('num_bilhete', $inscricao->num_bilhete)->first();

            if ($advogado) {
                $inscricao->advogado_id = $advogado->id;
                $inscricao->save();
            }

        }

        dd($res);


    }

    public function enviaSMS()
    {
        dd('erro');

        $vet_naoenviar = [
            7678,
            6662,
            5219,
            7782,
            7807,
            7980,
            7778,
            7823,
            5082,
            4081,
            6109,
            7062,
            5728,
            6294,
            8024,
            7560,
            7550
        ];

        $lista_advogados = Advogado::join('pessoa', 'pessoa.id', 'app_advogado.pessoa_id')
            ->where('app_advogado.estado', 'Aguarda Cerimónia')
            ->where('app_advogado.categoria', 'Estagiario')
            ->where('app_advogado.presenca_cerimonia', 'Ausente')
            ->orderBy('pessoa.nome')
            ->select('app_advogado.*', 'pessoa.id as id_pessoa')
            ->get();

        $obsms = new OmbalaController();

        foreach ($lista_advogados as $item) {

            set_time_limit(0);

            if (in_array($item->id, $vet_naoenviar)) {
                // dd('está no vetor' . $item->id);
            } else {

                $telefone = $item->getpessoa->telefone1;
                $nome = $item->getpessoa->nome;
                // $telefone = 930441268;
                $texto_mensagem = "COMUNICADO: Entrega Extraordinária de Cédulas Profissionais\n\nInforma-se aos Advogados Estagiários ausentes nas cerimónias anteriores que será realizada uma cerimónia extraordinária (data e local a anunciar).\n\nOs interessados devem confirmar presença em até 72 horas pelo contacto 921 148 148 ou presencialmente no Conselho, sob pena de não inclusão.";

                if ($telefone != "" && $telefone != null) {
                    $obsms->enviarMensagem($telefone, $texto_mensagem);
                    echo 'enviou mensagem ao ' . $nome;
                } else {
                    echo 'não enviou mensagem ao ' . $nome . ' por não ter número de telefone associado';
                }
            }

        }

    }


}

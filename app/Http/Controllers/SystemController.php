<?php

namespace App\Http\Controllers;

use App\Models\Advogadoatribuido;
use App\Models\Anexosregisto;
use App\Models\Denuncia;
use App\Models\Estagiariospatrono;
use App\Models\Galeria;
use App\Models\Historicoprocesso;
use App\Models\Historicosistema;
use App\Models\Inscricaoadvogado;
use App\Models\Mensagem;
use App\Models\Noticia;
use App\Models\Patrono;
use App\Models\Pedidoassistencia;
use App\Models\Pedidointervencao;
use App\Models\Pessoa;
use App\Models\Platform\Advogado;
use App\Models\Registoentrada;
use App\Models\User;
use Auth;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Mail;
use \PDF;
use RegexIterator;

class SystemController extends Controller
{

    public function diasUteis(): JsonResponse
    {
        $inicio = Carbon::now()->startOfWeek();      // Segunda
        $fim = Carbon::now()->startOfWeek()->addDays(4)->endOfDay(); // Sexta

        // Busca contagem agrupada por dia
        $registos = DB::table('registo_entrada')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->whereBetween('created_at', [$inicio, $fim])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        // Garante todos os dias (mesmo sem registos)
        $resultado = collect(range(0, 4))->map(function ($i) use ($inicio, $registos) {
            $dia = $inicio->copy()->addDays($i)->format('Y-m-d');

            return [
                'dia' => $dia,
                'valor' => $registos[$dia]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }

    public function diasUteisAssistencia(): JsonResponse
    {
        $inicio = Carbon::now()->startOfWeek();      // Segunda
        $fim = Carbon::now()->startOfWeek()->addDays(4)->endOfDay(); // Sexta

        // Busca contagem agrupada por dia
        $registos = DB::table('pedido_assistencia')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->whereBetween('created_at', [$inicio, $fim])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        // Garante todos os dias (mesmo sem registos)
        $resultado = collect(range(0, 4))->map(function ($i) use ($inicio, $registos) {
            $dia = $inicio->copy()->addDays($i)->format('Y-m-d');

            return [
                'dia' => $dia,
                'valor' => $registos[$dia]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }

    public function diasUteisInscricaoAdvogado(): JsonResponse
    {
        $inicio = Carbon::now()->startOfWeek();      // Segunda
        $fim = Carbon::now()->startOfWeek()->addDays(4)->endOfDay(); // Sexta

        // Busca contagem agrupada por dia
        $registos = DB::table('inscricao_advogado')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->where('tipo_processo_id', 2)
            ->whereBetween('created_at', [$inicio, $fim])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        // Garante todos os dias (mesmo sem registos)
        $resultado = collect(range(0, 4))->map(function ($i) use ($inicio, $registos) {
            $dia = $inicio->copy()->addDays($i)->format('Y-m-d');

            return [
                'dia' => $dia,
                'valor' => $registos[$dia]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }

    public function diasUteisInscricaoEstagiario(): JsonResponse
    {
        $inicio = Carbon::now()->startOfWeek();      // Segunda
        $fim = Carbon::now()->startOfWeek()->addDays(4)->endOfDay(); // Sexta

        // Busca contagem agrupada por dia
        $registos = DB::table('inscricao_advogado')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->where('tipo_processo_id', 3)
            ->whereBetween('created_at', [$inicio, $fim])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        // Garante todos os dias (mesmo sem registos)
        $resultado = collect(range(0, 4))->map(function ($i) use ($inicio, $registos) {
            $dia = $inicio->copy()->addDays($i)->format('Y-m-d');

            return [
                'dia' => $dia,
                'valor' => $registos[$dia]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }


    public function registosPorDiaMesAtual()
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $fimMes = Carbon::now()->endOfMonth();

        // Query: conta registos agrupados por dia
        $registos = DB::table('registo_entrada')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->whereBetween('created_at', [$inicioMes, $fimMes])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        $diasNoMes = $inicioMes->daysInMonth;

        // Monta o resultado com todos os dias do mês
        $resultado = collect(range(1, $diasNoMes))->map(function ($dia) use ($inicioMes, $registos) {
            $data = $inicioMes->copy()->day($dia)->format('Y-m-d');

            return [
                'dia' => $data,
                'valor' => $registos[$data]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }

    public function registosPorDiaMesAtualAssistencia()
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $fimMes = Carbon::now()->endOfMonth();

        // Query: conta registos agrupados por dia
        $registos = DB::table('pedido_assistencia')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->whereBetween('created_at', [$inicioMes, $fimMes])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        $diasNoMes = $inicioMes->daysInMonth;

        // Monta o resultado com todos os dias do mês
        $resultado = collect(range(1, $diasNoMes))->map(function ($dia) use ($inicioMes, $registos) {
            $data = $inicioMes->copy()->day($dia)->format('Y-m-d');

            return [
                'dia' => $data,
                'valor' => $registos[$data]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }

    public function registosPorDiaMesAtualInscricaoAdvogado()
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $fimMes = Carbon::now()->endOfMonth();

        // Query: conta registos agrupados por dia
        $registos = DB::table('inscricao_advogado')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->where('tipo_processo_id', 2)
            ->whereBetween('created_at', [$inicioMes, $fimMes])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        $diasNoMes = $inicioMes->daysInMonth;

        // Monta o resultado com todos os dias do mês
        $resultado = collect(range(1, $diasNoMes))->map(function ($dia) use ($inicioMes, $registos) {
            $data = $inicioMes->copy()->day($dia)->format('Y-m-d');

            return [
                'dia' => $data,
                'valor' => $registos[$data]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }

    public function registosPorDiaMesAtualInscricaoEstagiario()
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $fimMes = Carbon::now()->endOfMonth();

        // Query: conta registos agrupados por dia
        $registos = DB::table('inscricao_advogado')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total')
            ->where('tipo_processo_id', 3)
            ->whereBetween('created_at', [$inicioMes, $fimMes])
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy('dia');

        $diasNoMes = $inicioMes->daysInMonth;

        // Monta o resultado com todos os dias do mês
        $resultado = collect(range(1, $diasNoMes))->map(function ($dia) use ($inicioMes, $registos) {
            $data = $inicioMes->copy()->day($dia)->format('Y-m-d');

            return [
                'dia' => $data,
                'valor' => $registos[$data]->total ?? 0
            ];
        });

        return response()->json($resultado);
    }

    public function anexo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $anexo = Anexosregisto::create([
            'titulo' => $request->titulo,
            'tipo_anexo' => $request->tipo_anexo,
            'observacao' => $request->observacao,
            'registo_id' => $request->registo_id,
            'user_id' => Auth::id()
        ]);

        $anexo->hash = md5($anexo->titulo . $anexo->created_at . $anexo->registo_id);
        $anexo->save();

        //faz upload da imagem
        $ficheiro = '';

        try {
            if ($request->hasFile('anexo') && $request->file('anexo')->isValid()) {
                $ficheiro = $request->anexo->store('anexos-registo-entrada');
                $anexo->anexo = $ficheiro;
                $anexo->save();
            }
        } catch (Throwable $error) {
            // throw new Exception($error);
        }

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Adicionou um anexo para o processo ($anexo->titulo)", 'registo-entrada', $anexo->registo_id);
        ActividadesistemaController::historico_processo("Foi adicionado um anexo no seu processo.", $anexo->registo_id);
        return 'sucesso';

    }

    public function encaminhar_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $registo = Registoentrada::find($request->registo_id);
        $registo->encaminhado = $request->encaminhar_para;
        $registo->estado = 'pendente';
        $registo->nota_encaminhamento = $request->nota;
        $registo->save();

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Encaminhou o processo para $registo->encaminhado", 'registo-entrada', $registo->id);
        ActividadesistemaController::historico_processo("O seu processo foi encaminhado para $registo->encaminhado", $registo->id);
        return 'sucesso';

    }

    public function distribuicao_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $registo = Inscricaoadvogado::find($request->inscricao_id);
        if ($registo->observacao_distribuicao != $request->observacao_distribuicao) {

            $registo->observacao_distribuicao = $request->observacao_distribuicao;
            $registo->save();
            ActividadesistemaController::inserir(Auth::id(), "Registou uma observação ao fazer a distribuição do processo", 'registo-entrada', $registo->id);

        }
        if ($registo->data_levantamento_distribuicao != $request->data_levantamento_distribuicao) {

            $registo->data_levantamento_distribuicao = $request->data_levantamento_distribuicao;
            $registo->save();
            ActividadesistemaController::inserir(Auth::id(), "Registou a data de levantamento do processo para a análise do Conselheiro", 'registo-entrada', $registo->id);
        }
        if ($registo->data_entrega_distribuicao != $request->data_entrega_distribuicao) {

            $registo->data_entrega_distribuicao = $request->data_entrega_distribuicao;
            $registo->save();
            ActividadesistemaController::inserir(Auth::id(), "Registou a data de entrega do processo pelo Conselheiro", 'registo-entrada', $registo->id);
        }
        if ($registo->conselheiro_id != $request->conselheiro_id) {
            ActividadesistemaController::inserir(Auth::id(), "Distribuiu o processo para o Conselheiro: " . User::find($request->conselheiro_id)->getpessoa->nome, 'registo-entrada', $registo->id);
            $registo->conselheiro_id = $request->conselheiro_id;
            $registo->estado_distribuicao = 'Distribuido';
            $registo->save();
        }

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Encaminhou o processo para $registo->encaminhado", 'registo-entrada', $registo->id);
        return 'sucesso';

    }

    public function distribuicao_grupo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);

            $inscricao_adv->observacao_distribuicao = $request->observacao_distribuicao;
            $inscricao_adv->conselheiro_id = $request->conselheiro_id;
            $inscricao_adv->estado_distribuicao = 'Distribuido';
            $inscricao_adv->observacao_distribuicao = $request->observacao_distribuicao;
            $inscricao_adv->estado = 'análise de conselheiro';
            $inscricao_adv->save();

            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $registo->estado = 'em tratamento';
            $registo->save();

            // notifica o advogado por SMS e email
            $obmsg = new OmbalaController();
            $obmail = new MailController();
            $telefone = $inscricao_adv->telefone1;
            $nome = $registo->proveniencia;
            $email = $inscricao_adv->email;
            $data_entrada = $registo->data_entrada;
            $conselheiro = User::find($request->conselheiro_id);
            $nome_conselheiro = $conselheiro->getpessoa->nome;

            ActividadesistemaController::historico_processo("O processo foi entregue aos conselheiros para a devida análise", $registo->id);
            // $mensagem = "Caríssimo(a), o seu processo de inscrição para advogado foi entregue aos conselheiros para a devida análise.";
            // try {
            //     $obmsg->enviarMensagem($telefone, $mensagem);
            // } catch (\Throwable $th) {

            // }

            // $mensagem = "O seu processo de inscrição para advogado foi entregue aos conselheiros para a devida análise.";
            // try {
            //     $obmail->mailNotificacao($email, $nome, $mensagem, $data_entrada);
            // } catch (\Throwable $th) {

            // }

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido ao conselheiro $nome_conselheiro para a devida análise.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a distribuição do processo de inscrição para advogado do(a) senhor(a) $nome ao conselheiro $nome_conselheiro para a devida análise.", 'user', $inscricao_adv->id);

        }

        return 'sucesso';

    }

    public function trocar_conselheiro_grupo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);

            $inscricao_adv->conselheiro_id = $request->conselheiro_id;
            $inscricao_adv->estado_distribuicao = 'Distribuido';
            $inscricao_adv->data_levantamento_distribuicao = null;
            $inscricao_adv->data_entrega_distribuicao = null;
            $inscricao_adv->estado = 'análise de conselheiro';
            $inscricao_adv->save();

            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $registo->estado = 'em tratamento';
            $registo->save();

            // notifica o advogado por SMS e email
            $nome = $registo->proveniencia;
            $conselheiro = User::find($request->conselheiro_id);
            $nome_conselheiro = $conselheiro->getpessoa->nome;

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido ao conselheiro $nome_conselheiro para a devida análise.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a distribuição do processo de inscrição para advogado do(a) senhor(a) $nome ao conselheiro $nome_conselheiro para a devida análise.", 'user', $inscricao_adv->id);

        }

        return 'sucesso';

    }

    public function encaminharprocesso_grupo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $selecionados = $request->selecionados;

        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $registo = Registoentrada::find($item);

            if ($request->situacao_cedula == 'Sim') {

                $existe = Advogado::where('categoria', 'Advogado')->where('num_associado', $request->num_cedula)->first();
                if ($existe) {
                    return 'duplicado';
                }

                $registo->estado = 'deferido';
                $registo->save();

                // cria o processo de inscrição
                $conta = Inscricaoadvogado::where('tipo_processo_id', 2)->count();
                $conta = $conta + 1;

                $data_actual = date("Y-m-d H:i:s");

                $inscricao_adv = Inscricaoadvogado::create([
                    'hash' => Str::uuid(),
                    'codigo' => $conta . "/" . date("Y"),
                    'numero' => $conta,
                    'user_id' => Auth::user()->id,
                    'registo_entrada_id' => $registo->id,
                    'tipo_processo_id' => 2,
                    'estado_distribuicao' => 'Distribuido',
                    'telefone1' => $request->telefone_principal,
                    'num_bilhete' => $request->num_bilhete,
                    'telefone2' => $request->telefone_alternativo,
                    'email' => $request->email,
                    'data_levantamento_distribuicao' => $data_actual,
                    'data_levantamento_comissao_etica' => $data_actual,
                    'data_entrega_comissao_etica' => $data_actual,
                    'data_entrega_distribuicao' => $data_actual,
                    'sexo' => $request->sexo,
                    'data_despacho' => $data_actual,
                    'estado' => 'aguarda cerimonia',
                    'numero_cedula' => $request->num_cedula,
                    'cedula_disponivel' => 'Sim',
                    'data_emissao_cedula' => $request->data_emissao_cedula,
                    'despacho' => 'Deferido'
                ]);

                // insere na tabela das pessoas
                $pessoa = Pessoa::create([
                    'nome' => mb_strtoupper($registo->proveniencia, 'UTF-8'),
                    'num_documento' => $inscricao_adv->num_bilhete,
                    'email' => strtolower($inscricao_adv->email),
                    'telefone1' => $inscricao_adv->telefone1,
                    'telefone2' => $inscricao_adv->telefone2,
                    'documento' => 'Bilhete de Identidade',
                    'genero' => $inscricao_adv->sexo
                ]);

                // insere na tabela dos advogados
                $advogado = Advogado::create([
                    'categoria' => 'Advogado',
                    'nome_profissional' => $pessoa->nome,
                    'num_associado' => $inscricao_adv->numero_cedula,
                    'pessoa_id' => $pessoa->id,
                    'hash' => Str::uuid(),
                    'estado' => 'Aguarda Cerimónia',
                    'data_inscricao_oaa' => $inscricao_adv->data_emissao_cedula
                ]);

                $advogado->codigo = 'CPL' . $advogado->id;
                $advogado->save();
                $inscricao_adv->advogado_id = $advogado->id;
                $inscricao_adv->save();

                // notifica o advogado por SMS
                $obmsg = new OmbalaController();
                $telefone = $inscricao_adv->telefone1;
                $nome = $pessoa->nome;

                try {
                    $obmsg->enviarMensagem($telefone, "Caríssimo(a), saudações. A sua cédula já está disponível, mas deverá aguardar pela cerimónia de entrega.");
                } catch (\Throwable $th) {

                }

                // regista actividade no sistema
                ActividadesistemaController::inserir(Auth::id(), "A cédula já está disponível, aguardando a data de cerimónia de entrega", 'registo-entrada', $registo->id);
                ActividadesistemaController::inserir(Auth::id(), "Fez o registo da disponibilidade da cédula e aguardando a cerimónia de entrega", 'user', $inscricao_adv->id);


            } else {


                $registo->estado = 'em tratamento';
                $registo->save();

                // cria o processo de inscrição
                $conta = Inscricaoadvogado::where('tipo_processo_id', 2)->count();
                $conta = $conta + 1;

                $inscricao_adv = Inscricaoadvogado::create([
                    'hash' => Str::uuid(),
                    'codigo' => $conta . "/2026",
                    'numero' => $conta,
                    'user_id' => Auth::user()->id,
                    'registo_entrada_id' => $registo->id,
                    'tipo_processo_id' => 2,
                    'estado_distribuicao' => 'Distribuido',
                    'telefone1' => $request->telefone_principal,
                    'num_bilhete' => $request->num_bilhete,
                    'telefone2' => $request->telefone_alternativo,
                    'email' => $request->email,
                    'estado' => 'em tratamento'
                ]);

                if ($request->encaminhar_para == 'conselheiro') {

                    $inscricao_adv->conselheiro_id = $request->conselheiro_id;
                    $inscricao_adv->data_levantamento_distribuicao = $request->data_entrega_conselheiro;
                    $inscricao_adv->estado = 'análise de conselheiro';
                    $inscricao_adv->save();

                    ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido aos conselheiros para a devida análise.", 'registo-entrada', $registo->id);
                    ActividadesistemaController::inserir(Auth::id(), "Registou a distribuição do processo de inscrição para advogado aos conselheiros para a devida análise.", 'user', $inscricao_adv->id);

                } else if ($request->encaminhar_para == 'comissao') {

                    $inscricao_adv->data_levantamento_comissao_etica = $request->data_entrega_comissao;
                    $inscricao_adv->estado = 'análise comissão de ética';
                    $inscricao_adv->save();

                    ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido à comissão de ética para a devida análise.", 'registo-entrada', $registo->id);
                    ActividadesistemaController::inserir(Auth::id(), "Registou a distribuição do processo de inscrição para advogado à comissão de ética para a devida análise.", 'user', $inscricao_adv->id);

                } else if ($request->encaminhar_para == 'presidente') {

                    $inscricao_adv->estado = 'Sobre a mesa do Presidente';
                    $inscricao_adv->save();

                    ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido à mesa do presidente.", 'registo-entrada', $registo->id);
                    ActividadesistemaController::inserir(Auth::id(), "Registou a remessa do processo à mesa do presidente.", 'user', $inscricao_adv->id);

                } else if ($request->encaminhar_para == 'indeferido') {

                    $inscricao_adv->estado = 'em tratamento';
                    $inscricao_adv->despacho = 'Indeferido';
                    $inscricao_adv->observacao = $request->mensagem_despacho;
                    $inscricao_adv->data_despacho = $request->data_despacho;
                    $inscricao_adv->texto_despacho = $request->mensagem_despacho;
                    $inscricao_adv->save();

                    $mensagem = $request->mensagem_despacho;

                    ActividadesistemaController::inserir(Auth::id(), "O processo foi despachado como indeferido com a seguinte mensagem: $mensagem", 'registo-entrada', $registo->id);
                    ActividadesistemaController::inserir(Auth::id(), "Registou o despacho do processo como indeferido com a seguinte mensagem: $mensagem", 'user', $inscricao_adv->id);

                } else if ($request->encaminhar_para == 'cnacional') {

                    $inscricao_adv->estado = 'remetido ao CN';
                    $inscricao_adv->despacho = 'Deferido';
                    $inscricao_adv->data_remessa_cn = $request->data_remessacn;
                    $inscricao_adv->data_despacho = $request->data_remessacn;
                    $inscricao_adv->save();

                    ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido ao conselho nacional na data " . $request->data_remessacn, 'registo-entrada', $registo->id);
                    ActividadesistemaController::inserir(Auth::id(), "Registou a data de remessa do processo ao conselho nacional: " . $request->data_remessacn, 'user', $inscricao_adv->id);

                }

            }

        }

        return 'sucesso';

    }

    public function encaminharprocesso_individual_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $inscricao_adv = Inscricaoadvogado::find($request->inscricao_id);
        $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

        $inscricao_adv->despacho = null;
        $inscricao_adv->data_despacho = null;
        $inscricao_adv->save();

        $registo->estado = 'em tratamento';
        $registo->save();

        if ($request->encaminhar_para == 'conselheiro') {

            $inscricao_adv->data_levantamento_distribuicao = null;
            $inscricao_adv->data_entrega_distribuicao = null;
            $inscricao_adv->save();

            $inscricao_adv->conselheiro_id = $request->conselheiro_id;
            $inscricao_adv->data_levantamento_distribuicao = $request->data_entrega_conselheiro;
            $inscricao_adv->estado = 'análise de conselheiro';
            $inscricao_adv->save();

            ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido aos conselheiros para a devida análise.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a distribuição do processo de inscrição para advogado aos conselheiros para a devida análise.", 'user', $inscricao_adv->id);

        } else if ($request->encaminhar_para == 'comissao') {

            $inscricao_adv->data_entrega_comissao_etica = null;
            $inscricao_adv->save();

            $inscricao_adv->data_levantamento_comissao_etica = $request->data_entrega_comissao;
            $inscricao_adv->estado = 'análise comissão de ética';
            $inscricao_adv->save();

            ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido à comissão de ética para a devida análise.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a distribuição do processo de inscrição para advogado à comissão de ética para a devida análise.", 'user', $inscricao_adv->id);

        }

        return 'sucesso';

    }

    public function entrega_conselheiro_grupo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        // primeiro verifica se dos selecionados tem algum que já foi devolvido
        foreach ($selecionados as $item) {

            $inscricao_adv = Inscricaoadvogado::find($item);
            if ($inscricao_adv->data_levantamento_distribuicao == null) {
                $nome = $inscricao_adv->getregistoentrada->proveniencia;
                return "O processo de inscrição do senhor $nome ainda não tem a data que o conselheiro fez o levantamento. Não pode ser registado a data de devolução.";
            }

            if ($inscricao_adv->data_entrega_distribuicao != null) {
                $nome = $inscricao_adv->getregistoentrada->proveniencia;
                return "O processo de inscrição do senhor $nome já foi devolvido. Não pode ser devolvido duas vezes.";
            }

        }

        foreach ($selecionados as $item) {

            $inscricao_adv = Inscricaoadvogado::find($item);

            $inscricao_adv->data_entrega_distribuicao = $request->data_entrega_distribuicao;
            $inscricao_adv->save();

            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $registo->estado = 'em tratamento';
            $registo->save();

            // notifica o advogado por SMS e email
            $nome = $registo->proveniencia;
            $conselheiro = User::find($inscricao_adv->conselheiro_id);
            $nome_conselheiro = $conselheiro->getpessoa->nome;

            // regista actividade no sistema
            ActividadesistemaController::historico_processo("Após análise dos conselheiros, o processo foi devolvido para a área técnica.", $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "O(A) conselheiro(a) $nome_conselheiro fez a devolução do processo para a área técnica.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a devolução do processo de inscrição para advogado do(a) senhor(a) $nome analisado pelo(a) conselheiro(a) $nome_conselheiro.", 'user', $inscricao_adv->id);

        }

        return 'sucesso';

    }

    public function levantamento_conselheiro_grupo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        $conselheiro_id = null;
        $nome_conselheiro = '';

        // primeiro verifica se dos selecionados tem algum que já tem data de entrega ao conselheiro
        foreach ($selecionados as $item) {

            $inscricao_adv = Inscricaoadvogado::find($item);
            if ($inscricao_adv->data_levantamento_distribuicao != null) {

                $nome = $inscricao_adv->getregistoentrada->proveniencia;
                return response()->json([
                    'type' => 'error',
                    'data' => "O processo de inscrição do senhor $nome já tem a data que o Conselheiro fez o levantamento. Não pode ser registado duas vezes."
                ]);
            }

        }

        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);

            $inscricao_adv->data_levantamento_distribuicao = $request->data_levantamento_distribuicao;
            $inscricao_adv->save();

            $conselheiro_id = $inscricao_adv->conselheiro_id;
            $data = $inscricao_adv->data_levantamento_distribuicao;

            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $registo->estado = 'em tratamento';
            $registo->save();

            // notifica o advogado por SMS e email
            $nome = $registo->proveniencia;
            $conselheiro = User::find($inscricao_adv->conselheiro_id);
            $nome_conselheiro = $conselheiro->getpessoa->nome;

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "O(A) conselheiro(a) $nome_conselheiro fez o levantamento do processo na área técnica na data $data", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a data $data que o(a) conselheiro(a) levantou o processo de inscrição do(a) senhor(a) $nome.", 'user', $inscricao_adv->id);

        }

        // processo para gerar um pdf
        // $processos = Inscricaoadvogado::where('conselheiro_id', $conselheiro_id)
        //     ->where('data_levantamento_distribuicao', $data)->get();

        // $pdf = Pdf::loadView('documents-pdf.termo-entrega', [
        //     'processos' => $processos,
        //     'conselheiro' => $nome_conselheiro
        // ]);

        return response()->json([
            'type' => 'sucesso',
            'data' => "O registo foi efectuado efectuado com sucesso.",
            'conselheiro_id' => $conselheiro_id
        ]);

    }

    public function remessa_comissaoetica_grupo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        // primeiro verifica se dos selecionados tem algum que já foi remetido a comissao de ética
        foreach ($selecionados as $item) {

            $inscricao_adv = Inscricaoadvogado::find($item);
            $nome = $inscricao_adv->getregistoentrada->proveniencia;

            if ($request->remeter_comissao == 'Sim') {

                if ($inscricao_adv->data_levantamento_comissao_etica != null || $inscricao_adv->estado == 'análise comissão de ética') {
                    return "O processo de inscrição do senhor $nome já foi remetido à comissão de ética. Não pode ser remetido duas vezes.";
                }
            }

            if ($inscricao_adv->data_entrega_distribuicao == null) {
                return "O processo de inscrição do senhor $nome ainda não foi devolvido pelo conselheiro. Não pode ser entregue à comissáo de ética";
            }

        }

        foreach ($selecionados as $item) {

            $inscricao_adv = Inscricaoadvogado::find($item);

            if ($request->remeter_comissao == 'Sim') {

                $inscricao_adv->data_levantamento_comissao_etica = $request->data_remessa_comissao;
                $inscricao_adv->estado = 'análise comissão de ética';
                $inscricao_adv->save();

            } else if ($request->remeter_comissao == 'Presidente') {

                $inscricao_adv->estado = 'Sobre a mesa do Presidente';
                $inscricao_adv->save();

            }

            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $registo->estado = 'em tratamento';
            $registo->save();

            $telefone = $inscricao_adv->telefone1;
            $nome = $registo->proveniencia;
            $email = $inscricao_adv->email;
            $data_entrada = $registo->data_entrada;

            ActividadesistemaController::historico_processo("O processo foi remetido à comissão de ética para a devida análise.", $registo->id);

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido à comissão de ética para a devida análise.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a remessa do processo de inscrição para advogado do(a) senhor(a) $nome à comissão de ética para a devida análise.", 'user', $inscricao_adv->id);

        }

        return 'sucesso';

    }

    public function entrega_comissaoetica_grupo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        // primeiro verifica se dos selecionados tem algum que já foi devolvico pela comissao de ética
        foreach ($selecionados as $item) {

            $inscricao_adv = Inscricaoadvogado::find($item);
            $nome = $inscricao_adv->getregistoentrada->proveniencia;

            if ($inscricao_adv->data_entrega_comissao_etica != null) {
                return "O processo de inscrição do senhor $nome já foi devolvido pela comissão de ética. Não pode ser devolvido duas vezes.";
            }

            if ($inscricao_adv->data_entrega_distribuicao == null) {
                return "O processo de inscrição do senhor $nome ainda não foi devolvido pelo conselheiro. Não pode ser remetido à mesa do Presidente";
            }

            if ($inscricao_adv->data_levantamento_comissao_etica == null) {
                return "O processo de inscrição do senhor $nome ainda não foi entregue à comissão de ética. Não pode ser remetido à mesa do Presidente";
            }

        }

        foreach ($selecionados as $item) {

            $inscricao_adv = Inscricaoadvogado::find($item);

            $inscricao_adv->data_entrega_comissao_etica = $request->data_entrega_comissao_etica;
            $inscricao_adv->estado = 'Sobre a mesa do Presidente';
            $inscricao_adv->save();

            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $registo->estado = 'em tratamento';
            $registo->save();

            $obmsg = new OmbalaController();
            $obmail = new MailController();
            $telefone = $inscricao_adv->telefone1;
            $nome = $registo->proveniencia;
            $email = $inscricao_adv->email;
            $data_entrada = $registo->data_entrada;

            // $mensagem = "Caríssimo(a), o seu processo de inscrição para advogado foi avaliado pela comissão de ética e aguarda avaliação do Sr. Presidente do CPL.";
            // try {
            //     $obmsg->enviarMensagem($telefone, $mensagem);
            // } catch (\Throwable $th) {

            // }

            // $mensagem = "Caríssimo(a), o seu processo de inscrição para advogado foi avaliado pela comissão de ética e aguarda avaliação do Sr. Presidente do CPL.";
            // try {
            //     $obmail->mailNotificacao($email, $nome, $mensagem, $data_entrada);
            // } catch (\Throwable $th) {

            // }

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "O processo foi devolvido pela comissão de ética.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "O processo foi remetido à mesa do Sr. Presidente.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a devolução do processo de inscrição pela comissão de ética e remeteu à mesa do Sr. Presidente.", 'user', $inscricao_adv->id);
            ActividadesistemaController::historico_processo("Após análise, o processo foi devolvido para a área técnica e será remetido à mesa do Sr. Presidente.", $registo->id);
        }

        return 'sucesso';

    }

    public function entrega_comissaoetica_indeferido_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $inscricao_adv = Inscricaoadvogado::find($request->inscricao_id);

        $inscricao_adv->data_entrega_comissao_etica = $request->data_entrega_comissao_etica;
        $inscricao_adv->texto_despacho = $request->texto_despacho;
        $inscricao_adv->observacao = $request->texto_despacho;
        $inscricao_adv->observacao_comissao_etica = $request->texto_despacho;
        $inscricao_adv->observacao_distribuicao = $request->texto_despacho;
        $inscricao_adv->data_despacho = $request->data_entrega_comissao_etica;
        $inscricao_adv->despacho = 'Indeferido';
        $inscricao_adv->save();

        $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
        $registo->estado = 'indeferido';
        $registo->save();

        $obmsg = new OmbalaController();
        $obmail = new MailController();
        $telefone = $inscricao_adv->telefone1;
        $nome = $registo->proveniencia;
        $email = $inscricao_adv->email;
        $data_entrada = $registo->data_entrada;

        $mensagem = $inscricao_adv->texto_despacho;

        $mensagem = "Caríssimo(a), foi emitido um despacho para o seu processo de inscrição para advogado. Verifique o seu email.";
        // try {
        //     $obmsg->enviarMensagem($telefone, $mensagem);
        // } catch (\Throwable $th) {

        // }

        $mensagem = $inscricao_adv->texto_despacho;
        // try {
        //     $obmail->mailDespacho($email, $nome, $mensagem, $inscricao_adv->data_despacho);
        // } catch (\Throwable $th) {

        // }

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "O processo foi devolvido pela comissão de ética.", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "O processo foi despachado como indeferido com a seguinte observação: $mensagem", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Registou a devolução do processo de inscrição do(a) Sr(a). $nome pela comissão de ética, com o despacho indeferido", 'user', $inscricao_adv->id);
        ActividadesistemaController::historico_processo("O processo foi despachado como indeferido com a seguinte observação: $mensagem", $registo->id);

        return 'sucesso';

    }

    public function pedido_intervencao_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $pedido = Pedidointervencao::find($request->pedido_id);
        $pedido->estado = 'autorizado';
        $pedido->save();

        // transformar em um registo de entrada na secretaria
        $telefone = $pedido->advogado_id == null ? $pedido->telefone1 : $pedido->getadvogado->getpessoa->telefone1;
        $telefone2 = $pedido->advogado_id == null ? $pedido->telefone2 : $pedido->getadvogado->getpessoa->telefone2;
        $nome = $pedido->advogado_id == null ? $pedido->nome : $pedido->getadvogado->getpessoa->nome;
        $genero = $pedido->advogado_id == null ? $pedido->genero : $pedido->getadvogado->getpessoa->genero;
        $email = $pedido->advogado_id == null ? $pedido->email : $pedido->getadvogado->getpessoa->email;
        $num_documento = $pedido->advogado_id == null ? $pedido->num_documento : $pedido->getadvogado->getpessoa->num_documento;
        $categoria = $pedido->advogado_id == null ? $pedido->categoria : $pedido->getadvogado->categoria;
        $endereco = $pedido->advogado_id == null ? $pedido->endereco_escritorio : $pedido->getadvogado->endereco_escritorio;
        $municipio = $pedido->advogado_id == null ? $pedido->municipio_id : $pedido->getadvogado->municipio_id;

        $numero = Registoentrada::whereYear('created_at', now()->year)->count() + 1;
        $registo = Registoentrada::create([
            'assunto' => 'Solicitação de Defesa Oficiosa',
            'proveniencia' => $nome,
            'data_entrada' => date('Y-m-d'),
            'telefone' => $telefone,
            'telefone2' => $telefone2,
            'titulo' => $categoria,
            'tipo_processo_id' => 10,
            'endereco_requerente' => $endereco,
            'municipio_requerente' => $municipio,
            'destinatario' => 'CPL-OAA',
            'tipo_documento' => 'Requerimento',
            'user_id' => Auth::user()->id
        ]);

        $registo->hash = Str::uuid();
        $registo->numero = $numero;
        $registo->save();
        $registo->codigo = "$numero/" . now()->year;
        $registo->save();

        // coloca o anexo do processo
        $anexo = Anexosregisto::create([
            'titulo' => 'Processo de Solicitação de Defesa Oficiosa',
            'hash' => Str::uuid(),
            'tipo_anexo' => 'Documento',
            'anexo' => $pedido->documento_anexo,
            'user_id' => Auth::user()->id,
            'registo_id' => $registo->id
        ]);

        // transformar em advogado
        if ($pedido->advogado_id == null) {

            // verifica se a cédula está duplicada
            $existe = null;

            if ($pedido->categoria == 'Estagiario') {
                $existe = Advogado::where('categoria', $pedido->categoria)
                    ->where('num_estagiario', $pedido->num_cedula)->first();
            } else {
                $existe = Advogado::where('categoria', $pedido->categoria)
                    ->where('num_associado', $pedido->num_cedula)->first();
            }

            if ($existe != null) {
                return 'duplicado';
            }

            $pessoa = Pessoa::create([
                'nome' => mb_strtoupper($nome, 'UTF-8'),
                'num_documento' => $num_documento,
                'email' => strtolower($email),
                'telefone1' => $telefone,
                'telefone2' => $telefone2,
                'documento' => 'Bilhete de Identidade',
                'genero' => $genero
            ]);

            $advogado = Advogado::create([
                'categoria' => $pedido->categoria,
                'nome_profissional' => $pessoa->nome,
                'num_associado' => $pedido->categoria == 'Estagiario' ? null : $pedido->num_cedula,
                'num_estagiario' => $pedido->categoria == 'Advogado' ? null : $pedido->num_cedula,
                'pessoa_id' => $pessoa->id,
                'hash' => Str::uuid(),
                'nome_patrono' => $pedido->nome_patrono,
                'email_patrono' => $pedido->email_patrono,
                'telefone_patrono' => $pedido->telefone_patrono,
                'cedula_patrono' => $pedido->cedula_patrono,
                'nome_escritorio' => $pedido->nome_escritorio,
                'municipio_id' => $pedido->municipio_id,
                'endereco_escritorio' => $pedido->endereco_escritorio,
                'estado' => 'Registado'
            ]);

            $advogado->codigo = "CPL" . $advogado->id;
            $advogado->save();

            $pedido->advogado_id = $advogado->id;
            $pedido->save();

        }

        // notificar candidato
        $obmsg = new OmbalaController();
        $mensagem = "Caríssimo(a), a sua solicitação de defesa oficiosa foi aceite.";
        try {
            $obmsg->enviarMensagem($telefone, $mensagem);
        } catch (\Throwable $th) {

        }

        ActividadesistemaController::inserir(Auth::id(), "Processo de solicitação de defesa oficiosa registado na secretaria", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Processo de solicitação de defesa oficiosa autorizado", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Registou a entrada do processo de solicitação de defesa oficiosa do(a) Sr(a). $nome", 'user', $pedido->id);
        ActividadesistemaController::inserir(Auth::id(), "Autorizou a solicitação de defesa oficiosa do(a) Sr(a). $nome", 'user', $pedido->id);

        return 'sucesso';

    }

    public function pedido_intervencao_novo_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        // verifica se já esxite na bd
        if ($request->categoria == 'Advogado') {
            $existe = Advogado::where('categoria', 'Advogado')
                ->where('num_associado', $request->num_cedula)->first();
            if ($existe) {
                return 'duplicado';
            }
        } else {
            $existe = Advogado::where('categoria', 'Estagiario')
                ->where('num_estagiario', $request->num_cedula)->first();
            if ($existe) {
                return 'duplicado';
            }
        }

        // insere na tabela pessoa;
        $pessoa = Pessoa::create([
            'nome' => $request->nome_advogado,
            'num_documento' => $request->num_documento,
            'email' => $request->email,
            'telefone1' => $request->telefone1,
            'telefone2' => $request->telefone2,
            'documento' => 'Bilhete de Identidade',
            'genero' => $request->genero
        ]);

        $conta = Advogado::count() + 1;

        // insere na tabela de advogado
        $advogado = Advogado::create([
            'categoria' => $request->categoria,
            'num_associado' => $request->categoria == 'Advogado' ? $request->num_cedula : null,
            'num_estagiario' => $request->categoria == 'Estagiario' ? $request->num_cedula : null,
            'pessoa_id' => $pessoa->id,
            'codigo' => 'CPL' . $conta,
            'nome_patrono' => $request->nome_patrono,
            'email_patrono' => $request->email_patrono,
            'cedula_patrono' => $request->cedula_patrono,
            'telefone_patrono' => $request->telefone_patrono,
            'nome_escritorio' => $request->nome_escritorio,
            'municipio_id' => $request->municipio_id,
            'endereco_escritorio' => $request->endereco_escritorio,
            'hash' => Str::uuid()
        ]);

        // inserir na tabela de pedido de intervanção
        $pedido_interv = Pedidointervencao::create([
            'user_id' => Auth::user()->id,
            'advogado_id' => $advogado->id,
            'tipo_processo' => $request->tipo_processo,
            'hash' => Str::uuid()
        ]);

        return 'sucesso';

    }

    public function registo_associado_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        // verifica se já esxite na bd
        if ($request->categoria == 'Advogado') {
            $existe = Advogado::where('categoria', 'Advogado')
                ->where('num_associado', $request->num_associado)->first();
            if ($existe) {
                return 'duplicado';
            }
        } else {
            $existe = Advogado::where('categoria', 'Estagiario')
                ->where('num_estagiario', $request->num_estagiario)->first();
            if ($existe) {
                return 'duplicado';
            }
        }

        if ($request->cedula_patrono != null && $request->cedula_patrono != '') {

            if ($request->escolher_patrono == 'novo') {
                $existe = Advogado::where('categoria', 'Advogado')
                    ->where('num_associado', $request->cedula_patrono)->first();
                if ($existe) {
                    return 'duplicado-patrono';
                }
            } else {

                $existe = Advogado::where('categoria', 'Advogado')
                    ->where('num_associado', $request->cedula_patrono)->get();
                if (count($existe) > 1) {
                    return 'duplicado-patrono';
                }

            }


        }

        $existe = Pessoa::where('num_documento', $request->num_bi)
            ->first();
        if ($existe) {
            return 'bilhete';
        }

        // insere na tabela pessoa;
        $pessoa = Pessoa::create([
            'nome' => mb_strtoupper($request->nome_completo, 'UTF-8'),
            'num_documento' => $request->num_bi,
            'email' => $request->email,
            'telefone1' => $request->telefone1,
            'telefone2' => $request->telefone2,
            'documento' => 'Bilhete de Identidade',
            'genero' => $request->sexo
        ]);

        $conta = Advogado::count() + 1;

        // insere na tabela de advogado
        $advogado = Advogado::create([
            'categoria' => $request->categoria,
            'nome_profissional' => mb_strtoupper($request->nome_profissional, 'UTF-8'),
            'num_associado' => $request->num_associado,
            'num_estagiario' => $request->num_estagiario,
            'data_inscricao_oaa' => $request->data_inscricao_oaa,
            'data_inscricao_estagiario' => $request->data_inscricao_estagiario,
            'pessoa_id' => $pessoa->id,
            'codigo' => 'CPL' . $conta,
            'estado' => $request->estado,
            'user_id' => auth()->user()->id,
            'nome_escritorio' => $request->nome_escritorio,
            'municipio_id' => $request->categoria == 'Advogado' ? $request->municipio_id_adv : $request->municipio_id_est,
            'endereco_escritorio' => $request->categoria == 'Advogado' ? $request->endereco_profissional_adv : $request->endereco_escritorio_est,
            'hash' => Str::uuid()
        ]);

        if ($advogado->categoria == 'Estagiario') {
            if ($request->escolher_patrono == 'novo') {

                // insere na tabela pessoa
                $pessoa = Pessoa::create([
                    'nome' => mb_strtoupper($request->nome_patrono, 'UTF-8'),
                    'email' => mb_strtolower($request->email_patrono, 'UTF-8'),
                    'telefone1' => $request->tel_patrono,
                    'documento' => 'Bilhete de Identidade'
                ]);

                $conta = Advogado::count() + 1;

                // insere na tabela de advogado
                $advogado_pat = Advogado::create([
                    'categoria' => 'Advogado',
                    'nome_profissional' => mb_strtoupper($request->nome_patrono, 'UTF-8'),
                    'num_associado' => $request->cedula_patrono,
                    'pessoa_id' => $pessoa->id,
                    'codigo' => 'CPL' . $conta,
                    'estado' => 'Registado',
                    'user_id' => auth()->user()->id,
                    'municipio_id' => $request->municipio_id_est,
                    'nome_escritorio' => $request->nome_escritorio,
                    'endereco_escritorio' => $request->endereco_escritorio_est,
                    'hash' => Str::uuid()
                ]);

                // insere na tabela dos patronos
                $new_patrono = Patrono::create([
                    'advogado_id' => $advogado_pat->id,
                    'hash' => Str::uuid(),
                    'user_id' => Auth::user()->id
                ]);

                $adv_est = Estagiariospatrono::create([
                    'estagiario_id' => $advogado->id,
                    'patrono_id' => $new_patrono->id,
                    'estado' => 'frequenta',
                    'user_id' => Auth::user()->id
                ]);

            } else {
                $adv_est = Estagiariospatrono::create([
                    'estagiario_id' => $advogado->id,
                    'patrono_id' => $request->id_patrono_filtrado,
                    'estado' => 'frequenta',
                    'user_id' => Auth::user()->id
                ]);

                //actualiza os dados do patrono escolhido

                $pat_escolhido = Patrono::find($request->id_patrono_filtrado);
                $pat_advogado = Advogado::find($pat_escolhido->advogado_id);
                $pat_pessoa = Pessoa::find($pat_advogado->pessoa_id);

                $pat_advogado->nome_profissional = $request->nome_patrono;
                $pat_advogado->save();
                $pat_escolhido->nome = $request->nome_patrono;
                $pat_escolhido->save();

                if ($request->tel_patrono != '' && $request->tel_patrono != null) {
                    $pat_pessoa->telefone1 = $request->tel_patrono;
                    $pat_pessoa->save();
                    $pat_escolhido->telefone = $request->tel_patrono;
                    $pat_escolhido->save();
                }
                if ($request->email_patrono != '' && $request->email_patrono != null) {
                    $pat_pessoa->email = $request->email_patrono;
                    $pat_pessoa->save();
                    $pat_escolhido->email = $request->email_patrono;
                    $pat_escolhido->save();
                }
                if ($request->nome_escritorio != '' && $request->nome_escritorio != null) {
                    $pat_advogado->nome_escritorio = $request->nome_escritorio;
                    $pat_advogado->save();
                    $pat_escolhido->nome_escritorio = $request->nome_escritorio;
                    $pat_escolhido->save();
                }
                if ($request->endereco_escritorio_est != '' && $request->endereco_escritorio_est != null) {
                    $pat_advogado->endereco_escritorio = $request->endereco_escritorio_est;
                    $pat_advogado->save();
                    $pat_escolhido->endereco_escritorio = $request->endereco_escritorio_est;
                    $pat_escolhido->save();
                }
                if ($request->municipio_id_est != '' && $request->municipio_id_est != null) {
                    $pat_advogado->municipio_id = $request->municipio_id_est;
                    $pat_advogado->save();
                    $pat_escolhido->municipio_id = $request->municipio_id_est;
                    $pat_escolhido->save();
                }
                if ($request->cedula_patrono != '' && $request->cedula_patrono != null) {
                    $pat_advogado->num_associado = $request->cedula_patrono;
                    $pat_advogado->save();
                    $pat_escolhido->num_cedula = $request->cedula_patrono;
                    $pat_escolhido->save();
                }

            }
        }

        return 'sucesso';

    }

    public function registo_associado_atribuir_advogado_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        // verifica se já esxite na bd
        if ($request->categoria == 'Advogado') {
            $existe = Advogado::where('categoria', 'Advogado')
                ->where('num_associado', $request->num_associado)->first();
            if ($existe) {
                return 'duplicado';
            }
        } else {
            $existe = Advogado::where('categoria', 'Estagiario')
                ->where('num_estagiario', $request->num_estagiario)->first();
            if ($existe) {
                return 'duplicado';
            }
        }

        $existe = Pessoa::where('num_documento', $request->num_bi)
            ->first();
        if ($existe) {
            return 'bilhete';
        }

        // insere na tabela pessoa;
        $pessoa = Pessoa::create([
            'nome' => mb_strtoupper($request->nome_completo, 'UTF-8'),
            'num_documento' => $request->num_bi,
            'email' => $request->email,
            'telefone1' => $request->telefone1,
            'telefone2' => $request->telefone2,
            'documento' => 'Bilhete de Identidade',
            'genero' => $request->sexo
        ]);

        $conta = Advogado::count() + 1;

        // insere na tabela de advogado
        $advogado = Advogado::create([
            'categoria' => $request->categoria,
            'nome_profissional' => $request->nome_profissional,
            'num_associado' => $request->num_associado,
            'num_estagiario' => $request->num_estagiario,
            'data_inscricao_oaa' => $request->data_inscricao_oaa,
            'data_inscricao_estagiario' => $request->data_inscricao_estagiario,
            'pessoa_id' => $pessoa->id,
            'codigo' => 'CPL' . $conta,
            'nome_patrono' => $request->nome_patrono,
            'email_patrono' => $request->email_patrono,
            'cedula_patrono' => $request->num_cedula_patrono,
            'telefone_patrono' => $request->tel_patrono,
            'nome_escritorio' => $request->categoria == 'Advogado' ? $request->nome_escritorio_adv : $request->nome_escritorio_est,
            'estado' => 'Registado',
            'presenca_cerimonia' => 'Presente',
            'user_id' => auth()->user()->id,
            'municipio_id' => $request->categoria == 'Advogado' ? $request->municipio_id_adv : $request->municipio_id_est,
            'endereco_escritorio' => $request->categoria == 'Advogado' ? $request->endereco_profissional_adv : $request->endereco_escritorio_est,
            'hash' => Str::uuid()
        ]);

        // atribui nos advogados que vão fazer a assistência jurídica
        $registo = Registoentrada::find($request->registo_id);
        $atribuicao = Advogadoatribuido::create([
            'registo_entrada_id' => $registo->id,
            'advogado_id' => $advogado->id,
            'user_id' => auth()->user()->id
        ]);

        $nome_advogado = $advogado->getpessoa->nome;

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Atribuição de advogado para a assistência judiciária", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Atribuiu o advogado $nome_advogado para a assistência judiciária", 'user', auth()->user()->id);

        return 'sucesso';

    }

    public function confirmar_atribuicao_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $registo = Registoentrada::find($request->registo_id);

        $atribuicoes = Advogadoatribuido::where('registo_entrada_id', $registo->id)->get();

        if (count($atribuicoes) == 0) {
            return 'sem-advogado';
        }

        $pedido = Pedidoassistencia::where('registo_entrada_id', $registo->id)->first();
        if ($pedido == null) {
            $registo->estado = 'em tratamento';
            $registo->encaminhado = 'Secretaria';
            $registo->save();

            // processo de notificação dos advogados que vão fazer a assistência judiciária

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "Confirmação daAtribuição de advogados para a assistência judiciária", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Confirmou a atribuição de advogados para a assistência judiciária", 'user', auth()->user()->id);
        } else {

        }

        return 'sucesso';

    }

    public function registo_associado_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $advogado = Advogado::find($request->advogado_id);
        $pessoa = Pessoa::find($advogado->pessoa_id);

        // verifica se já esxite na bd
        if ($request->categoria == 'Advogado') {
            $existe = Advogado::where('categoria', 'Advogado')
                ->where('num_associado', $request->num_associado)
                ->where('pessoa_id', '!=', $pessoa->id)->first();
            if ($existe) {
                return 'duplicado';
            }
        } else {
            $existe = Advogado::where('categoria', 'Estagiario')
                ->where('num_estagiario', $request->num_estagiario)
                ->where('pessoa_id', '!=', $pessoa->id)->first();
            if ($existe) {
                return 'duplicado';
            }
        }

        if ($request->cedula_patrono != null && $request->cedula_patrono != '') {
            $existe = Advogado::where('categoria', 'Advogado')
                ->where('num_associado', $request->cedula_patrono)->get();
            if ($existe) {
                if (count($existe) > 1) {
                    return 'duplicado-patrono';
                }
            }
        }

        $existe = Pessoa::where('num_documento', $request->num_bi)
            ->where('id', '!=', $pessoa->id)
            ->first();

        if ($existe) {
            return 'bilhete';
        }

        // actualiza na tabela pessoa;
        $pessoa->nome = mb_strtoupper($request->nome_completo, 'UTF-8');
        $pessoa->num_documento = mb_strtoupper($request->num_bi, 'UTF-8');
        $pessoa->email = mb_strtolower($request->email, 'UTF-8');
        $pessoa->telefone1 = $request->telefone1;
        $pessoa->telefone2 = $request->telefone2;
        $pessoa->documento = 'Bilhete de Identidade';
        $pessoa->genero = $request->sexo;
        $pessoa->save();

        // actualiza na tabela de advogado
        $advogado->categoria = $request->categoria;
        $advogado->nome_profissional = $request->nome_profissional;
        $advogado->num_associado = $request->num_associado;
        $advogado->num_estagiario = $request->num_estagiario;
        $advogado->data_inscricao_oaa = $request->data_inscricao_oaa;
        $advogado->data_inscricao_estagiario = $request->data_inscricao_estagiario;
        // $advogado->nome_patrono = $request->nome_patrono;
        // $advogado->email_patrono = $request->email_patrono;
        // $advogado->telefone_patrono = $request->tel_patrono;
        // $advogado->nome_escritorio = $request->nome_escritorio;
        $advogado->estado = $request->estado;
        $advogado->municipio_id = $request->categoria == 'Advogado' ? $request->municipio_id_adv : $request->municipio_id_est;
        $advogado->endereco_escritorio = $request->categoria == 'Advogado' ? $request->endereco_profissional_adv : $request->endereco_escritorio_est;
        $advogado->save();


        if ($request->categoria == 'Estagiario') {
            // não tinha patrono atribuído e agora tem patrono atribuído
            if ($request->patronoactual_id == '' || $request->patronoactual_id == null) {
                if ($request->escolher_patrono == 'novo') {

                    // insere na tabela pessoa
                    $pessoa = Pessoa::create([
                        'nome' => mb_strtoupper($request->nome_patrono, 'UTF-8'),
                        'email' => mb_strtolower($request->email_patrono, 'UTF-8'),
                        'telefone1' => $request->tel_patrono,
                        'documento' => 'Bilhete de Identidade'
                    ]);

                    $conta = Advogado::count() + 1;

                    // insere na tabela de advogado
                    $advogado_pat = Advogado::create([
                        'categoria' => 'Advogado',
                        'nome_profissional' => mb_strtoupper($request->nome_patrono, 'UTF-8'),
                        'num_associado' => $request->cedula_patrono,
                        'pessoa_id' => $pessoa->id,
                        'codigo' => 'CPL' . $conta,
                        'estado' => 'Registado',
                        'user_id' => auth()->user()->id,
                        'municipio_id' => $request->municipio_id_est,
                        'nome_escritorio' => $request->nome_escritorio,
                        'endereco_escritorio' => $request->endereco_escritorio_est,
                        'hash' => Str::uuid()
                    ]);

                    // insere na tabela dos patronos
                    $new_patrono = Patrono::create([
                        'advogado_id' => $advogado_pat->id,
                        'hash' => Str::uuid(),
                        'user_id' => Auth::user()->id
                    ]);

                    $adv_est = Estagiariospatrono::create([
                        'estagiario_id' => $advogado->id,
                        'patrono_id' => $new_patrono->id,
                        'estado' => 'frequenta',
                        'user_id' => Auth::user()->id
                    ]);

                } else if ($request->escolher_patrono == 'existe') {
                    $adv_est = Estagiariospatrono::create([
                        'estagiario_id' => $advogado->id,
                        'patrono_id' => $request->id_patrono_filtrado,
                        'estado' => 'frequenta',
                        'user_id' => Auth::user()->id
                    ]);
                }
            } else {

                $patrono = Patrono::find($request->patronoactual_id);
                if ($patrono) {

                    $adv_patrono = Advogado::find($patrono->advogado_id);
                    if ($adv_patrono) {
                        $adv_patrono->nome_profissional = mb_strtoupper($request->nome_patrono, 'UTF-8');
                        $adv_patrono->num_associado = $request->cedula_patrono;
                        $adv_patrono->nome_escritorio = $request->nome_escritorio;
                        $adv_patrono->endereco_escritorio = $request->endereco_escritorio_est;
                        $adv_patrono->municipio_id = $request->municipio_id_est;
                        $adv_patrono->save();
                        $pessoa_patrono = Pessoa::find($adv_patrono->pessoa_id);
                        if ($pessoa_patrono) {
                            $pessoa_patrono->email = mb_strtolower($request->email_patrono, 'UTF-8');
                            $pessoa_patrono->telefone1 = $request->tel_patrono;
                            $pessoa_patrono->save();
                        }
                    }

                }


            }
        }

        $nome = $pessoa->nome;
        ActividadesistemaController::inserir(Auth::user()->id, "Actualizou os dados do $nome", 'user');

        return 'sucesso';

    }

    public function registo_patrono_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $patrono = Patrono::find($request->patrono_id);
        $advogado = null;
        $pessoa = null;

        if ($patrono->advogado_id != null) {
            $advogado = Advogado::find($patrono->advogado_id);
            $pessoa = Pessoa::find($advogado->pessoa_id);
        }

        // verifica se já esxite na bd
        if ($advogado != null) {
            $existe = Advogado::where('categoria', 'Advogado')
                ->where('num_associado', $request->num_associado)
                ->where('pessoa_id', '!=', $pessoa->id)->first();
            if ($existe) {
                return 'duplicado';
            }
        }

        if ($pessoa != null) {
            $existe = Pessoa::where('num_documento', $request->num_bi)
                ->where('id', '!=', $pessoa->id)
                ->first();

            if ($existe) {
                return 'bilhete';
            }
        }

        // actualiza na tabela pessoa;
        if ($pessoa != null) {
            $pessoa->nome = mb_strtoupper($request->nome_completo, 'UTF-8');
            $pessoa->num_documento = $request->num_bi;
            $pessoa->email = $request->email;
            $pessoa->telefone1 = $request->telefone1;
            $pessoa->telefone2 = $request->telefone2;
            $pessoa->documento = 'Bilhete de Identidade';
            $pessoa->genero = $request->genero;
            $pessoa->save();
        }

        // actualiza na tabela de advogado
        if ($advogado != null) {
            $advogado->nome_profissional = mb_strtoupper($request->nome_profissional, 'UTF-8');
            $advogado->num_associado = $request->num_associado;
            $advogado->data_inscricao_oaa = $request->data_inscricao_oaa;
            $advogado->endereco_escritorio = $request->endereco_escritorio;
            $advogado->estado = 'Registado';
            $advogado->municipio_id = $request->municipio_id;
            $advogado->save();
        }

        // actualiza na tabela patrono
        $patrono->nome_escritorio = $request->nome_escritorio;
        $patrono->endereco_escritorio = $request->endereco_escritorio;
        $patrono->municipio_id = $request->municipio_id;
        $patrono->save();

        return 'sucesso';

    }

    public function data_cerimonia_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $advogado = Advogado::find($request->advogado_id);
        $pessoa = Pessoa::find($advogado->pessoa_id);

        // garantir que tem o número do bilhete registado
        if ($pessoa->num_documento == null || $pessoa->num_documento == '') {
            return 'bilhete';
        }

        if ($advogado->categoria == 'Advogado') {
            $advogado->data_cerimonia_associado = $request->data_cerimonia;
        } else {
            $advogado->data_cerimonia_estagiario = $request->data_cerimonia;
        }
        $advogado->estado = 'Registado';
        $advogado->save();

        // verifica na tabela de processo de inscrição
        $insc = Inscricaoadvogado::where('advogado_id', $advogado->id)->first();
        if ($insc) {
            $insc->estado = 'Cédula Entregue';
            $insc->data_cerimonia = $request->data_cerimonia;
            $insc->save();
            $registo = Registoentrada::find($insc->registo_entrada_id);
            if ($registo) {
                $registo->estado = 'concluido';
                $registo->save();
            }
        } else {
            $registo = Registoentrada::where('proveniencia', $pessoa->nome)->first();
            if ($registo) {
                $registo->estado = 'concluido';
                $registo->save();
                $insc = Inscricaoadvogado::where('registo_entrada_id', $registo->id)->first();
                if ($insc) {
                    $insc->estado = 'Cédula Entregue';
                    $insc->data_cerimonia = $request->data_cerimonia;
                    $insc->advogado_id = $advogado->id;
                    $insc->save();
                }
            }
        }

        return 'sucesso';

    }

    public function data_cerimonia_grupo_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        foreach ($selecionados as $item) {

            $advogado = Advogado::find($item);
            $pessoa = Pessoa::find($advogado->pessoa_id);

            // garantir que tem o número do bilhete registado
            if ($pessoa->num_documento == null || $pessoa->num_documento == '') {
                return 'bilhete';
            }

            if ($request->presente_ausente_grupo == 'presente') {
                if ($advogado->categoria == 'Advogado') {
                    $advogado->data_cerimonia_associado = $request->data_cerimonia;
                    $advogado->save();
                } else {
                    $advogado->data_cerimonia_estagiario = $request->data_cerimonia;
                    $advogado->save();
                }

                $advogado->presenca_cerimonia = 'Presente';
                $advogado->estado = 'Registado';
                $advogado->save();

                // verifica na tabela de processo de inscrição
                $insc = Inscricaoadvogado::where('advogado_id', $advogado->id)->first();
                if ($insc) {
                    $insc->estado = 'Cédula Entregue';
                    $insc->data_cerimonia = $request->data_cerimonia;
                    $insc->save();
                    $registo = Registoentrada::find($insc->registo_entrada_id);
                    if ($registo) {
                        $registo->estado = 'concluido';
                        $registo->save();
                    }
                } else {
                    $registo = Registoentrada::where('proveniencia', $pessoa->nome)->first();
                    if ($registo) {
                        $registo->estado = 'concluido';
                        $registo->save();
                        $insc = Inscricaoadvogado::where('registo_entrada_id', $registo->id)->first();
                        if ($insc) {
                            $insc->estado = 'Cédula Entregue';
                            $insc->data_cerimonia = $request->data_cerimonia;
                            $insc->advogado_id = $advogado->id;
                            $insc->save();
                        }
                    }
                }
            } else {
                if ($advogado->categoria == 'Advogado') {
                    $advogado->data_cerimonia_associado = $request->data_cerimonia;
                    $advogado->save();
                } else {
                    $advogado->data_cerimonia_estagiario = $request->data_cerimonia;
                    $advogado->save();
                }

                $advogado->presenca_cerimonia = 'Ausente';
                $advogado->save();

                // verifica na tabela de processo de inscrição
                $insc = Inscricaoadvogado::where('advogado_id', $advogado->id)->first();
                if ($insc) {
                    $insc->estado = 'Ausente na Cerimónia';
                    $insc->data_cerimonia = $request->data_cerimonia;
                    $insc->save();
                    $registo = Registoentrada::find($insc->registo_entrada_id);
                    if ($registo) {
                        $registo->estado = 'ausente na cerimónia';
                        $registo->save();
                    }
                } else {
                    $registo = Registoentrada::where('proveniencia', $pessoa->nome)->first();
                    if ($registo) {
                        $registo->estado = 'ausente na cerimónia';
                        $registo->save();
                        $insc = Inscricaoadvogado::where('registo_entrada_id', $registo->id)->first();
                        if ($insc) {
                            $insc->estado = 'Ausente na Cerimónia';
                            $insc->data_cerimonia = $request->data_cerimonia;
                            $insc->advogado_id = $advogado->id;
                            $insc->save();
                        }
                    }
                }

            }

        }

        return 'sucesso';

    }

    public function retornar_lista_cerimonia_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $selecionados = $request->selecionados;

        foreach ($selecionados as $item) {

            $advogado = Advogado::find($item);
            $advogado->presenca_cerimonia = 'Presente';
            $advogado->save();

        }

        return 'sucesso';

    }

    public function pedido_intervencao_delete(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $pedido_id = $request->pedido_id;
        $pedido = Pedidointervencao::find($pedido_id);
        $pedido->estado = 'cancelado';
        $pedido->motivo_rejeicao = $request->motivo_rejeicao;
        $pedido->save();

        // notificar candidato pela suspensão
        $obmsg = new OmbalaController();
        $obmail = new MailController();

        $telefone = $pedido->advogado_id == null ? $pedido->telefone1 : $pedido->getadvogado->getpessoa->telefone1;
        $nome = $pedido->advogado_id == null ? $pedido->nome : $pedido->getadvogado->getpessoa->nome;
        $email = $pedido->advogado_id == null ? $pedido->email : $pedido->getadvogado->getpessoa->email;

        $mensagem = "Caríssimo(a), a sua solicitação de defesa oficiosa foi rejeitada. Verifique o seu email.";
        try {
            $obmsg->enviarMensagem($telefone, $mensagem);
        } catch (\Throwable $th) {

        }

        $mensagem = $pedido->motivo_rejeicao;
        try {
            $obmail->mailNotificacaoDefesa($email, $nome, $mensagem);
        } catch (\Throwable $th) {

        }

        ActividadesistemaController::inserir(Auth::id(), "Rejeitou a solicitação de uma defesa oficiosa do(a) Sr(a). $nome", 'user', $pedido->id);

        return 'sucesso';
    }

    public function estagiario_patrono_delete(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $registo = Estagiariospatrono::find($request->id);

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Exclusão de um advogado estagiário na lista de um patrono", 'geral', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Eliminou um advogado estagiário na lista de um patrono", 'user', auth()->user()->id);

        $registo->delete();
        return 'sucesso';

    }

    public function atribuir_advogado_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $registo = Registoentrada::find($request->registo_id);
        $advogado = Advogado::find($request->advogado_id);

        $existe = Advogadoatribuido::where('registo_entrada_id', $registo->id)
            ->where('advogado_id', $advogado->id)
            ->first();

        if ($existe) {
            return 'duplicado';
        }

        if ($advogado->categoria == 'Advogado') {

            if ($advogado->num_associado == null) {
                return 'sem cédula';
            } else if ($advogado->municipio_id == null) {
                return 'municipio';
            } else if ($advogado->endereco_escritorio == null) {
                return 'endereco';
            } else if ($advogado->getpessoa->telefone1 == null || $advogado->getpessoa->telefone1 == '') {
                return 'telefone';
            }

        }

        if ($advogado->categoria == 'Estagiario') {

            if ($advogado->num_estagiario == null) {
                return 'sem cédula';
            } else if ($advogado->getpessoa->telefone1 == null || $advogado->getpessoa->telefone1 == '') {
                return 'telefone';
            }

            // verifica se o estagiário tem patrono atribuído
            $est_patrono = Estagiariospatrono::where('estagiario_id', $advogado->id)->first();
            if ($est_patrono) {
                $patrono = Patrono::find($est_patrono->patrono_id);
                if ($patrono) {
                    $adv_patrono = Advogado::find($patrono->advogado_id);
                    if ($adv_patrono) {
                        if ($adv_patrono->municipio_id == null) {
                            return 'municipio';
                        } else if ($adv_patrono->endereco_escritorio == null || $adv_patrono->endereco_escritorio == '') {
                            return 'endereco';
                        } else if ($adv_patrono->getpessoa->telefone1 == null || $adv_patrono->getpessoa->telefone1 == '') {
                            return 'telefone';
                        }
                    } else {
                        return 'sem patrono';
                    }
                } else {
                    return 'sem patrono';
                }
            } else {
                return 'sem patrono';
            }

        }

        $atribuicao = Advogadoatribuido::create([
            'registo_entrada_id' => $registo->id,
            'advogado_id' => $advogado->id,
            'user_id' => auth()->user()->id
        ]);

        $nome_advogado = $advogado->getpessoa->nome;

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Atribuição de advogado para a assistência judiciária", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Atribuiu o advogado $nome_advogado para a assistência judiciária", 'user', auth()->user()->id);

        return 'sucesso';

    }

    public function verificar_atribuicao_advogado_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $advogado = Advogado::find($request->advogado_id);

        if ($advogado->categoria == 'Advogado') {

            if ($advogado->num_associado == null) {
                return 'sem cédula';
            } else if ($advogado->municipio_id == null) {
                return 'municipio';
            } else if ($advogado->endereco_escritorio == null) {
                return 'endereco';
            } else if ($advogado->getpessoa->telefone1 == null || $advogado->getpessoa->telefone1 == '') {
                return 'telefone';
            }

        }

        if ($advogado->categoria == 'Estagiario') {

            if ($advogado->num_estagiario == null) {
                return 'sem cédula';
            }

            // verifica se o estagiário tem patrono atribuído
            $est_patrono = Estagiariospatrono::where('estagiario_id', $advogado->id)->first();
            if ($est_patrono) {
                $patrono = Patrono::find($est_patrono->patrono_id);
                if ($patrono) {
                    $adv_patrono = Advogado::find($patrono->advogado_id);
                    if ($adv_patrono) {
                        if ($adv_patrono->municipio_id == null) {
                            return 'municipio';
                        } else if ($adv_patrono->endereco_escritorio == null) {
                            return 'endereco';
                        }
                    } else {
                        return 'sem patrono';
                    }
                } else {
                    return 'sem patrono';
                }
            } else {
                return 'sem patrono';
            }

        }

        return 'sucesso';

    }

    // verificar actividades e notificações relacionadas a esta função
    public function atribuir_advogado_delete(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $registo = Registoentrada::find($request->registo_id);
        $id = $request->id;

        $existe = Advogadoatribuido::find($id);
        $existe->delete();

        return 'sucesso';

    }

    public function registo_inscricao_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $conta_estagiarios = 0;
        $registo = Registoentrada::find($request->registo_entrada_id);
        $mensagem_not = "";

        $ob = new MailController();
        $obmsg = new OmbalaController();
        $nome = $registo->proveniencia;

        $patrono_id = null;

        $numero = '';
        if ($registo->tipo_processo_id == 2) {
            $numero = Inscricaoadvogado::where('tipo_processo_id', 2)->whereYear('created_at', now()->year)
                ->max('numero') ?? 0;
            $numero = $numero + 1;
        } else {
            $numero = Inscricaoadvogado::where('tipo_processo_id', 3)->whereYear('created_at', now()->year)
                ->max('numero') ?? 0;
            $numero = $numero + 1;
        }

        // registo de inscrição para advogados
        if ($request->tipo_processo_id == 2) {

            // verifica se o número do bilhete está repetido
            $existe = Pessoa::where('num_documento', $request->num_bilhete)->first();
            if ($existe) {
                $adv = Advogado::where('pessoa_id', $existe->id)->first();
                if ($adv->categoria == 'Advogado' || $adv->categoria == 'Por especificar') {
                    return 'bilhete duplicado na base de dados';
                } else {

                }
            }

            // rotina de validação da declaração

            // $res = $this->validar_declaracao($request->num_bilhete, $request->codigo_validacao);
            $res = true;

            if ($res == true) {

                $inscricao = Inscricaoadvogado::create([
                    'hash' => Str::uuid(),
                    'numero' => $numero,
                    'codigo' => $numero . "IA/" . now()->year,
                    'observacao' => $request->observacao2,
                    'tipo_processo_id' => $registo->tipo_processo_id,
                    'sexo' => $request->sexo == null ? 'Não Definido' : $request->sexo,
                    'telefone1' => $request->telefone1,
                    'telefone2' => $request->telefone2,
                    'num_bilhete' => $request->num_bilhete,
                    'email' => $request->email,
                    'codigo_valid_dec' => $request->codigo_validacao,
                    'acto_pretendido' => $request->acto_pretendido,
                    'registo_entrada_id' => $registo->id,
                    'user_id' => Auth::user()->id
                ]);

                $registo->estado = 'em tratamento';
                $registo->save();

                $nome = $registo->proveniencia;

                ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição registado pela área técnica.", 'registo-entrada', $registo->id);
                ActividadesistemaController::inserir(Auth::id(), "Processo está aguardando por avaliação de conselheiros e comissão de ética.", 'registo-entrada', $registo->id);
                ActividadesistemaController::inserir(Auth::id(), "Registou o processo de inscrição ($inscricao->id)", 'user', $inscricao->id);
                ActividadesistemaController::historico_processo("O processo foi registado pela área técnica.", $registo->id);

            } else {
                return $res;
            }

            NotificacaoController::send_num_processo($inscricao->telefone1, $inscricao->email, $nome, $inscricao->codigo);

            return 'sucesso';

        }

        // registo de inscrição para advogados estagiários
        else {

            // verifica se o número do bilhete está repetido
            $existe = Pessoa::where('num_documento', $request->num_bilhete)->first();
            if ($existe) {
                return 'bilhete';
            }

            // casos de processo de indicação de patrono
            if ($request->acto_pretendido == 'Indicação de Patrono') {

                $inscricao = Inscricaoadvogado::create([
                    'hash' => Str::uuid(),
                    'numero' => $numero,
                    'codigo' => $numero . "IAE/" . now()->year,
                    'observacao' => $request->observacao,
                    'texto_despacho' => $request->observacao,
                    'tipo_processo_id' => $registo->tipo_processo_id,
                    'sexo' => $request->genero == null ? 'Não Definido' : $request->genero,
                    'telefone1' => $request->telefone1,
                    'telefone2' => $request->telefone2,
                    'email' => $request->email,
                    'acto_pretendido' => $request->acto_pretendido,
                    'registo_entrada_id' => $registo->id,
                    'estado' => 'em tratamento',
                    'despacho' => null,
                    'data_despacho' => null,
                    'patrono_id' => null,
                    'num_bilhete' => $request->num_bilhete,
                    'user_id' => Auth::user()->id
                ]);

                $mensagem_not = "O seu processo foi registado na área técnica, estando em falta a indicação do patrono";
                ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição registado pela área técnica.", 'registo-entrada', $registo->id);
                ActividadesistemaController::inserir(Auth::id(), "Processo está pendente aguardando indicação de patrono", 'registo-entrada', $registo->id);
                ActividadesistemaController::historico_processo("O processo foi registado na área técnica, estando em falta a indicação do patrono", $registo->id);
                ActividadesistemaController::inserir(Auth::id(), "Registou o processo de inscrição para advogado estagiário do(a) Sr(a). $nome", 'user', $inscricao->id);

                NotificacaoController::send_num_processo($inscricao->telefone1, $inscricao->email, $nome, $inscricao->codigo);

                $registo->estado = 'em tratamento';
                $registo->save();

                return 'sucesso';

            }

            // casos de inscrição normais
            else {

                if ($request->escolher_patrono == 'existe') {

                    if ($request->patrono_id == null || $request->patrono_id == '' || $request->patrono_id == 0) {
                        return 'sem patrono';
                    }

                    // verifica se tem muitos estagiários associados a este patrono
                    if ($request->patrono_id != null && $request->patrono_id != '' && $request->patrono_id != 0) {
                        $patrono = Patrono::find($request->patrono_id);
                        if ($patrono) {
                            $conta_estagiarios = count($patrono->estagiarios);
                        }
                    }

                    // faz validações e actualiza os dados do patrono
                    $patrono_id = $request->patrono_id;
                    $patrono = Patrono::find($patrono_id);
                    $advogado = Advogado::find($patrono->advogado_id);
                    $pessoa = Pessoa::find($advogado->pessoa_id);

                    if ($request->cedula_patrono != null && $request->cedula_patrono != '') {
                        $existe = null;
                        $existe = Advogado::where('categoria', 'Advogado')
                            ->where('num_associado', $request->cedula_patrono)
                            ->where('pessoa_id', '!=', $pessoa->id)->first();

                        if ($existe) {
                            return 'duplicado';
                        }

                        $advogado->num_associado = $request->cedula_patrono;
                        $advogado->save();
                    }

                    if ($request->tel_patrono != null && $request->tel_patrono != '') {
                        $pessoa->telefone1 = $request->tel_patrono;
                        $pessoa->save();
                    }

                    if ($request->email_patrono != null && $request->email_patrono != '') {
                        $pessoa->email = $request->email_patrono;
                        $pessoa->save();
                    }

                    if ($request->nome_escritorio != null && $request->nome_escritorio != '') {
                        $advogado->nome_escritorio = $request->nome_escritorio;
                        $advogado->save();
                    }

                    if ($request->endereco_escritorio != null && $request->endereco_escritorio != '') {
                        $advogado->endereco_escritorio = $request->endereco_escritorio;
                        $advogado->save();
                    }

                    if ($request->municipio_id != null && $request->municipio_id != '') {
                        $advogado->municipio_id = $request->municipio_id;
                        $advogado->save();
                    }

                }

                if ($request->escolher_patrono == 'novo') {

                    if ($request->nome_patrono == null || $request->nome_patrono == '') {
                        return 'sem patrono';
                    }

                    if ($request->endereco_escritorio == null || $request->endereco_escritorio == '') {
                        return 'sem patrono';
                    }

                    if ($request->municipio_id == null || $request->municipio_id == '') {
                        return 'sem patrono';
                    }

                    // cadastra pessoa
                    $pessoa = Pessoa::create([
                        'nome' => mb_strtoupper($request->nome_patrono, 'UTF-8'),
                        'email' => $request->email_patrono,
                        'telefone1' => $request->tel_patrono,
                        'documento' => 'Bilhete de Identidade',
                    ]);

                    // cadastra advogado
                    $advogado = Advogado::create([
                        'categoria' => 'Advogado',
                        'nome_profissional' => $pessoa->nome,
                        'num_associado' => $request->cedula_patrono,
                        'pessoa_id' => $pessoa->id,
                        'hash' => Str::uuid(),
                        'endereco_escritorio' => $request->endereco_escritorio,
                        'municipio_id' => $request->municipio_id,
                        'nome_escritorio' => $request->nome_escritorio,
                        'estado' => 'Registado',
                        'user_id' => Auth::user()->id
                    ]);

                    $advogado->codigo = "CPL" . $advogado->id;
                    $advogado->save();

                    // cadastra patrono
                    $patrono = Patrono::create([
                        'hash' => Str::uuid(),
                        'advogado_id' => $advogado->id,
                        'user_id' => Auth::user()->id
                    ]);

                    $patrono_id = $patrono->id;
                    $conta_estagiarios = 0;

                }

                $dataHoje = date('Y-m-d');

                $inscricao = Inscricaoadvogado::create([
                    'hash' => Str::uuid(),
                    'numero' => $numero,
                    'codigo' => $numero . "IAE/" . now()->year,
                    'observacao' => $request->observacao,
                    'texto_despacho' => $request->observacao,
                    'tipo_processo_id' => $registo->tipo_processo_id,
                    'sexo' => $request->genero == null ? 'Não Definido' : $request->genero,
                    'telefone1' => $request->telefone1,
                    'telefone2' => $request->telefone2,
                    'email' => $request->email,
                    'acto_pretendido' => $request->acto_pretendido,
                    'registo_entrada_id' => $registo->id,
                    'num_bilhete' => $request->num_bilhete,
                    'user_id' => Auth::user()->id
                ]);

                $registo->estado = 'em tratamento';
                $registo->save();

                // se o número de estagiários for permitido
                if ($conta_estagiarios <= 11) {

                    $inscricao->patrono_id = $patrono_id;
                    $inscricao->save();

                    $est = Estagiariospatrono::create([
                        'patrono_id' => $patrono_id,
                        'inscricao_advogado_id' => $inscricao->id,
                        'estado' => 'frequenta',
                        'user_id' => Auth::user()->id
                    ]);

                    // se tiver algum texto de observação de indeferimento, envia notificação e coloca nos indeferidos
                    if ($request->observacao != null && $request->observacao != '') {

                        $inscricao->despacho = 'Indeferido';
                        $inscricao->data_despacho = $dataHoje;
                        $inscricao->estado = 'em tratamento';
                        $inscricao->data_remessa_cn = null;
                        $inscricao->save();

                        $mensagem_not = $request->observacao;

                        ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição registado pela área técnica.", 'registo-entrada', $registo->id);
                        ActividadesistemaController::inserir(Auth::id(), "Processo despachado como Indeferido: $mensagem_not", 'registo-entrada', $registo->id);
                        ActividadesistemaController::historico_processo("O processo foi despachado como Indeferido: $mensagem_not", $registo->id);

                        try {

                            $letra = $mensagem_not[0];
                            $letra = mb_strtoupper($letra, 'UTF-8');
                            $mensagem_not[0] = $letra;

                            $obmsg->enviarMensagem($inscricao->telefone1, "Caríssimo(a), foi emitido o seguinte despacho para o seu processo de inscrição: $mensagem_not.");
                            if ($request->email != null && $request->email != '') {
                                $ob->mailDespacho($request->email, $nome, $mensagem_not, $inscricao->data_despacho);
                            }
                        } catch (\Throwable $th) {

                        }

                    } else {

                        $inscricao->despacho = null;
                        $inscricao->data_despacho = null;
                        $inscricao->estado = 'Sobre a mesa do Presidente';
                        $inscricao->save();

                        $mensagem_not = "O seu processo foi registado na área técnica. O processo aguarda pela assinatura do Presidente";

                        ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição registado pela área técnica.", 'registo-entrada', $registo->id);
                        ActividadesistemaController::inserir(Auth::id(), "Processo aguardando a assinatura do Presidente.", 'registo-entrada', $registo->id);
                        ActividadesistemaController::historico_processo("O processo foi registado na área técnica e remetido à mesa do Sr. Presidente.", $registo->id);

                    }

                }
                // se o número de estagiários não for permitido
                else if ($conta_estagiarios > 11) {

                    $mensagem_not = "O seu patrono não poderá orientá-lo, uma vez que já atingiu o limite de 10 estagiários permitido.";

                    $inscricao->despacho = 'Indeferido';
                    $inscricao->data_despacho = $dataHoje;
                    $inscricao->estado = 'em tratamento';
                    $inscricao->data_remessa_cn = null;
                    $inscricao->texto_despacho = $mensagem_not;
                    $inscricao->save();

                    try {

                        $letra = $mensagem_not[0];
                        $letra = mb_strtoupper($letra, 'UTF-8');
                        $mensagem_not[0] = $letra;

                        $obmsg->enviarMensagem($inscricao->telefone1, "Caríssimo(a), foi emitido o seguinte despacho para o seu processo de inscrição: $mensagem_not.");
                        if ($request->email != null && $request->email != '') {
                            $ob->mailDespacho($request->email, $nome, $mensagem_not, $inscricao->data_despacho);
                        }
                    } catch (\Throwable $th) {

                    }
                }

                ActividadesistemaController::inserir(Auth::id(), "Registou o processo de inscrição para advogado estagiário do(a) Sr(a). $nome", 'user', $inscricao->id);
                NotificacaoController::send_num_processo($inscricao->telefone1, $inscricao->email, $nome, $inscricao->codigo);

                return 'sucesso';

            }



        }

    }

    // função para actualizar apenas registos de inscrição de advogados
    public function registo_inscricao_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $inscricao = Inscricaoadvogado::find($request->inscricao_id);
        $registo = Registoentrada::find($inscricao->registo_entrada_id);

        $inscricao->observacao = $request->observacao2;
        $inscricao->sexo = $request->sexo == null ? 'Não Definido' : $request->sexo;
        $inscricao->telefone1 = $request->telefone1;
        $inscricao->telefone2 = $request->telefone2;
        $inscricao->email = $request->email;
        $inscricao->save();

        ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição actualizado pela área técnica.", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Actualizou o processo de inscrição ($inscricao->id)", 'user', $inscricao->id);
        ActividadesistemaController::historico_processo("O processo foi actualizado pela área técnica.", $registo->id);

        return 'sucesso';

    }

    public function editar_inscricao_estagiario_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $registo = Registoentrada::find($request->registo_entrada_id);
        $inscricao = Inscricaoadvogado::where('registo_entrada_id', $request->registo_entrada_id)->first();

        $patrono_id = null;
        $conta_estagiarios = 0;
        $mensagem_not = "";

        $ob = new MailController();
        $obmsg = new OmbalaController();
        $nome = $registo->proveniencia;

        $existe = Pessoa::where('num_documento', $request->num_bilhete)->get();
        if (count($existe) >= 1) {
            return 'bilhete';
        }

        // casos de processo de indicação de patrono
        if ($request->acto_pretendido == 'Indicação de Patrono') {
            $dataHoje = date('Y-m-d');

            $inscricao->observacao = $request->observacao;
            $inscricao->texto_despacho = $request->observacao;
            $inscricao->sexo = $request->genero == null ? 'Não Definido' : $request->genero;
            $inscricao->telefone1 = $request->telefone1;
            $inscricao->telefone2 = $request->telefone2;
            $inscricao->email = $request->email;
            $inscricao->despacho = null;
            $inscricao->data_despacho = null;
            $inscricao->patrono_id = null;
            $inscricao->num_bilhete = $request->num_bilhete;
            $inscricao->acto_pretendido = 'Indicação de Patrono';
            $inscricao->estado = 'em tratamento';
            $inscricao->save();

            $mensagem_not = "O seu processo foi actualizado na área técnica, estando em falta a indicação do patrono";
            ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição actualizado pela área técnica.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Processo está pendente aguardando indicação de patrono", 'registo-entrada', $registo->id);
            ActividadesistemaController::historico_processo("O processo foi actualizado na área técnica, estando em falta a indicação do patrono", $registo->id);


        }
        // casos de inscrição normais
        else {

            if ($request->escolher_patrono == 'existe' || $request->escolher_patrono == 'actual') {

                if ($request->patrono_id == null || $request->patrono_id == '' || $request->patrono_id == 0) {
                    return 'sem patrono';
                }

                // verifica se tem muitos estagiários associados a este patrono
                if ($request->patrono_id != null && $request->patrono_id != '' && $request->patrono_id != 0) {
                    $patrono = Patrono::find($request->patrono_id);
                    if ($patrono) {
                        $conta_estagiarios = count($patrono->estagiarios);
                        if ($conta_estagiarios >= 15 && $inscricao->estado != 'remetido ao CN') {
                            return 'maximo';
                        }
                    }
                }

                // faz validações e actualiza os dados do patrono
                $patrono_id = $request->patrono_id;
                $patrono = Patrono::find($patrono_id);
                $advogado = Advogado::find($patrono->advogado_id);
                $pessoa = Pessoa::find($advogado->pessoa_id);

                if ($request->num_cedula_patrono != null && $request->num_cedula_patrono != '') {
                    $existe = null;
                    $existe = Advogado::where('categoria', 'Advogado')
                        ->where('num_associado', $request->num_cedula_patrono)
                        ->where('pessoa_id', '!=', $pessoa->id)->first();

                    if ($existe) {
                        return 'duplicado';
                    }

                    $advogado->num_associado = $request->num_cedula_patrono;
                    $advogado->save();
                }

                if ($request->tel_patrono != null && $request->tel_patrono != '') {
                    $pessoa->telefone1 = $request->tel_patrono;
                    $pessoa->save();
                }

                if ($request->email_patrono != null && $request->email_patrono != '') {
                    $pessoa->email = $request->email_patrono;
                    $pessoa->save();
                }

                if ($request->nome_escritorio != null && $request->nome_escritorio != '') {
                    $advogado->nome_escritorio = $request->nome_escritorio;
                    $advogado->save();
                }

                if ($request->endereco_escritorio != null && $request->endereco_escritorio != '') {
                    $advogado->endereco_escritorio = $request->endereco_escritorio;
                    $advogado->save();
                }

                if ($request->municipio_id != null && $request->municipio_id != '') {
                    $advogado->municipio_id = $request->municipio_id;
                    $advogado->save();
                }

            }

            if ($request->escolher_patrono == 'novo') {

                if ($request->nome_patrono == null || $request->nome_patrono == '') {
                    return 'sem patrono';
                }

                if ($request->endereco_escritorio == null || $request->endereco_escritorio == '') {
                    return 'sem patrono';
                }

                if ($request->municipio_id == null || $request->municipio_id == '') {
                    return 'sem patrono';
                }

                // cadastra pessoa
                $pessoa = Pessoa::create([
                    'nome' => mb_strtoupper($request->nome_patrono, 'UTF-8'),
                    'email' => $request->email_patrono,
                    'telefone1' => $request->tel_patrono,
                    'documento' => 'Bilhete de Identidade',
                ]);

                // cadastra advogado
                $advogado = Advogado::create([
                    'categoria' => 'Advogado',
                    'nome_profissional' => $pessoa->nome,
                    'num_associado' => $request->num_cedula_patrono,
                    'pessoa_id' => $pessoa->id,
                    'hash' => Str::uuid(),
                    'endereco_escritorio' => $request->endereco_escritorio,
                    'municipio_id' => $request->municipio_id,
                    'nome_escritorio' => $request->nome_escritorio,
                    'estado' => 'Registado',
                    'user_id' => Auth::user()->id
                ]);

                $advogado->codigo = "CPL" . $advogado->id;
                $advogado->save();

                // cadastra patrono
                $patrono = Patrono::create([
                    'hash' => Str::uuid(),
                    'advogado_id' => $advogado->id,
                    'user_id' => Auth::user()->id
                ]);

                $patrono_id = $patrono->id;
                $conta_estagiarios = 0;


            }

            $dataHoje = date('Y-m-d');

            $inscricao->observacao = $request->observacao;
            $inscricao->texto_despacho = $request->observacao;
            $inscricao->sexo = $request->genero == null ? 'Não Definido' : $request->genero;
            $inscricao->telefone1 = $request->telefone1;
            $inscricao->telefone2 = $request->telefone2;
            $inscricao->email = $request->email;
            $inscricao->acto_pretendido = $request->acto_pretendido;
            $inscricao->num_bilhete = $request->num_bilhete;
            $inscricao->save();

            // se o número de estagiários for permitido
            if ($conta_estagiarios <= 15 || $inscricao->estado == 'remetido ao CN') {

                // verifica se o registo anterior tinha patrono e se for igual ao actual, garante que o estagiário foi atribuído
                if ($inscricao->patrono_id != null && $inscricao->patrono_id == $request->patrono_id) {

                    $est = Estagiariospatrono::where('patrono_id', $inscricao->patrono_id)
                        ->where('inscricao_advogado_id', $inscricao->id)->first();
                    if ($est == null) {
                        $est = Estagiariospatrono::create([
                            'patrono_id' => $patrono_id,
                            'inscricao_advogado_id' => $inscricao->id,
                            'estado' => 'frequenta',
                            'user_id' => Auth::user()->id
                        ]);
                    }

                }

                // verifica se o registo anterior tinha patrono e se é diferente do novo, faz actualização
                if ($inscricao->patrono_id != null && $inscricao->patrono_id != $request->patrono_id) {

                    $est = Estagiariospatrono::where('patrono_id', $inscricao->patrono_id)
                        ->where('inscricao_advogado_id', $inscricao->id)->first();
                    if ($est) {
                        $est->patrono_id = $patrono_id;
                        $est->save();
                        $inscricao->patrono_id = $patrono_id;
                        $inscricao->save();
                    }

                    ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição actualizado pela área técnica, com actualização do patrono.", 'registo-entrada', $registo->id);

                }

                // se o registo anterior não tinha patrono, adiciona o patrono
                if ($inscricao->patrono_id == null) {

                    $inscricao->patrono_id = $patrono_id;
                    $inscricao->save();

                    $est = Estagiariospatrono::create([
                        'patrono_id' => $patrono_id,
                        'inscricao_advogado_id' => $inscricao->id,
                        'estado' => 'frequenta',
                        'user_id' => Auth::user()->id
                    ]);

                    ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição actualizado pela área técnica, com nova indicação do patrono.", 'registo-entrada', $registo->id);

                }

                // se tiver algum texto de observação de indeferimento, envia notificação e coloca nos indeferidos
                if ($request->observacao != null && $request->observacao != '') {

                    $inscricao->despacho = 'Indeferido';
                    $inscricao->data_despacho = $dataHoje;
                    $inscricao->estado = 'em tratamento';
                    $inscricao->data_remessa_cn = null;
                    $inscricao->save();

                    $mensagem_not = $request->observacao;

                    ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição actualizado pela área técnica.", 'registo-entrada', $registo->id);
                    ActividadesistemaController::inserir(Auth::id(), "Processo despachado como Indeferido: $mensagem_not", 'registo-entrada', $registo->id);
                    ActividadesistemaController::historico_processo("O processo foi despachado como Indeferido: $mensagem_not", $registo->id);

                    try {

                        $letra = $mensagem_not[0];
                        $letra = mb_strtoupper($letra, 'UTF-8');
                        $mensagem_not[0] = $letra;

                        $obmsg->enviarMensagem($inscricao->telefone1, "Caríssimo(a), foi emitido o seguinte despacho para o seu processo de inscrição: $mensagem_not.");
                        if ($request->email != null && $request->email != '') {
                            $ob->mailDespacho($request->email, $nome, $mensagem_not, $inscricao->data_despacho);
                        }
                    } catch (\Throwable $th) {

                    }

                } else {

                    if ($inscricao->estado == 'remetido ao CN') {

                        return 'sucesso-cn';

                    } else {

                        $inscricao->despacho = null;
                        $inscricao->data_despacho = null;
                        $inscricao->estado = 'Sobre a mesa do Presidente';
                        $inscricao->save();

                        $mensagem_not = "O seu processo foi actualizado na área técnica. O processo aguarda pela assinatura do Presidente";

                        ActividadesistemaController::inserir(Auth::id(), "Processo de inscrição actualizado pela área técnica.", 'registo-entrada', $registo->id);
                        ActividadesistemaController::inserir(Auth::id(), "Processo aguardando a assinatura do Presidente.", 'registo-entrada', $registo->id);
                        ActividadesistemaController::historico_processo("O processo foi actualizado na área técnica e remetido à mesa do Sr. Presidente.", $registo->id);

                    }

                }

            }
            // se o número de estagiários não for permitido
            else if ($conta_estagiarios > 15 && $inscricao->estado != 'remetido ao CN') {

                if ($inscricao->patrono_id != null) {

                    $est = Estagiariospatrono::where('patrono_id', $inscricao->patrono_id)
                        ->where('inscricao_advogado_id', $inscricao->id)->first();
                    if ($est) {
                        $est->delete();
                        $inscricao->patrono_id = null;
                        $inscricao->save();
                    }

                }

                $inscricao->despacho = 'Indeferido';
                $inscricao->data_despacho = $dataHoje;
                $inscricao->estado = 'em tratamento';
                $inscricao->data_remessa_cn = null;
                $inscricao->save();

                $mensagem_not = "O seu patrono não poderá orientá-lo, uma vez que já atingiu o limite de 10 estagiários permitido.";

                try {

                    $letra = $mensagem_not[0];
                    $letra = mb_strtoupper($letra, 'UTF-8');
                    $mensagem_not[0] = $letra;

                    $obmsg->enviarMensagem($inscricao->telefone1, "Caríssimo(a), foi emitido o seguinte despacho para o seu processo de inscrição: $mensagem_not.");
                    if ($request->email != null && $request->email != '') {
                        $ob->mailDespacho($request->email, $nome, $mensagem_not, $inscricao->data_despacho);
                    }
                } catch (\Throwable $th) {

                }
            }

        }

        ActividadesistemaController::inserir(Auth::id(), "Editou o registo do processo de inscrição para advogado estagiário do(a) Sr(a). $nome", 'user', $inscricao->id);
        return 'sucesso';

    }

    public function registo_remetercn_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;

        // verificar se os que estão a ser remetidos têm todos a data de despacho como deferido

        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);
            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

            $nome = $registo->proveniencia;

            if ($inscricao_adv->data_despacho == null || $inscricao_adv->despacho != 'Deferido') {
                return "O processo do(a) Sr(a). $nome ainda não tem a data de despacho e não tem o deferimento do Presidente";
            }

            if ($inscricao_adv->tipo_processo_id == 3 && ($inscricao_adv->patrono_id == null || $inscricao_adv->patrono_id == '')) {
                return "O processo do(a) Sr(a). $nome ainda não tem patrono atribuído e não pode ser remetido ao Conselho Nacional";
            }

        }

        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);
            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $registo->estado = 'deferido';
            $registo->save();
            $inscricao_adv->despacho = 'Deferido';
            $inscricao_adv->estado = 'remetido ao CN';
            $inscricao_adv->save();

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "Processo remetido ao Conselho Nacional pela área técnica.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Remeteu o processo de inscrição ao conselho nacional.", 'user', $inscricao_adv->id);

        }

        return 'sucesso';


    }

    public function dataremessacn_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;
        // dd($request->all());
        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);
            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

            $inscricao_adv->data_remessa_cn = $request->data_remessa_cn;
            $inscricao_adv->save();

            $data = $inscricao_adv->data_despacho;
            $data_sms = explode('-', $data);
            $data = $data_sms[2] . "/" . $data_sms[1] . "/" . $data_sms[0];

            // notifica o advogado por SMS
            $obmsg = new OmbalaController();
            $telefone = $registo->telefone;
            $nome = $registo->proveniencia;
            $mensagem = "Caríssimo(a), o seu processo de inscrição foi despachado como Deferido aos " . $data . ".";

            try {
                $obmsg->enviarMensagem($telefone, $mensagem);
            } catch (\Throwable $th) {

            }

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "Processo remetido ao Conselho Nacional na data $data.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a data de remessa ao Conselho Nacional ($data) do processo de inscrição do(a) Sr(a). $nome", 'user', $inscricao_adv->id);
            ActividadesistemaController::historico_processo("O processo foi remetido ao Conselho Nacional na data $data", $registo->id);

        }

        return 'sucesso';


    }

    public function datadespacho_presidente_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $selecionados = $request->selecionados;
        // dd($request->all());
        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);
            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);
            $nome = $registo->proveniencia;

            if ($inscricao_adv->despacho == 'Indeferido') {
                return 'indeferido';
            }

            if ($inscricao_adv->tipo_processo_id == 3 && $inscricao_adv->patrono_id == null) {
                return "O processo do(a) Sr(a). $nome não tem patrono atribuído. Não pode ser registado a data de despacho";
            }

            $registo->estado = 'deferido';
            $registo->save();

            $inscricao_adv->data_despacho = $request->data_despacho;
            $inscricao_adv->despacho = 'Deferido';
            $inscricao_adv->save();

            $data = $request->data_despacho;

            // notifica o advogado por SMS
            $telefone = $registo->telefone;
            $nome = $registo->proveniencia;

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "Processo despachado pelo Presidente como Deferido na data $data.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Registou a data de despacho ($data) do Presidente como Deferido do processo de inscrição do(a) Sr(a). $nome", 'user', $inscricao_adv->id);
            ActividadesistemaController::historico_processo("O processo foi despachado como Deferido na data $data", $registo->id);

        }

        return 'sucesso';


    }

    public function indicacao_patrono_mudarindeferido_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $inscricao_adv = Inscricaoadvogado::find($request->inscricao_id);
        $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

        $data_hoje = date('Y-m-d');
        if ($request->data_despacho != null && $request->data_despacho != '' && $request->data_despacho != 0 && $request->data_despacho != 'undefined') {
            $data_hoje = $request->data_despacho;
        }

        $registo->estado = 'indeferido';
        $registo->save();

        $inscricao_adv->despacho = 'Indeferido';
        $inscricao_adv->estado = 'em tratamento';
        $inscricao_adv->data_despacho = $data_hoje;
        $inscricao_adv->acto_pretendido = 'Inscrição';
        $inscricao_adv->observacao = $request->mensagem_despacho;
        $inscricao_adv->texto_despacho = $request->mensagem_despacho;
        $inscricao_adv->save();

        // notifica o advogado por SMS
        $obmsg = new OmbalaController();
        $ob = new MailController();
        $telefone = $registo->telefone;
        $email = $inscricao_adv->email;
        $nome = $registo->proveniencia;
        $mensagem_not = $inscricao_adv->texto_despacho;

        $letra = $mensagem_not[0];
        $letra = mb_strtoupper($letra, 'UTF-8');
        $mensagem_not[0] = $letra;

        try {
            $obmsg->enviarMensagem($telefone, "Caríssimo(a), foi emitido o seguinte despacho para o seu processo de inscrição: $mensagem_not.");
            if ($email != null && $email != '') {
                $ob->mailDespacho($email, $nome, $mensagem_not, $inscricao_adv->data_despacho);
            }
        } catch (\Throwable $th) {

        }

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Processo alterado para indeferido com a seguinte mensagem: $inscricao_adv->texto_despacho", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Alterou o estado do processo ($inscricao_adv->codigo) para indeferido com a seguinte mensagem: $inscricao_adv->texto_despacho", 'user', $inscricao_adv->id);
        ActividadesistemaController::historico_processo("O processo foi alterado para indeferido com a seguinte mensagem: $inscricao_adv->texto_despacho", $registo->id);

        return 'sucesso';

    }

    public function registo_mudarindeferido_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $inscricao_adv = Inscricaoadvogado::find($request->inscricao_id);
        $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

        if ($request->encaminhar_para == 'indeferido') {

            $registo->estado = 'indeferido';
            $registo->save();

            $inscricao_adv->despacho = 'Indeferido';
            $inscricao_adv->estado = 'em tratamento';
            $inscricao_adv->data_despacho = $request->data_despacho;
            $inscricao_adv->observacao = $request->mensagem_despacho;
            $inscricao_adv->texto_despacho = $request->mensagem_despacho;
            $inscricao_adv->save();

            // notifica o advogado por SMS
            $obmsg = new OmbalaController();
            $ob = new MailController();
            $telefone = $registo->telefone;
            $email = $inscricao_adv->email;
            $nome = $registo->proveniencia;
            $mensagem_not = $inscricao_adv->texto_despacho;

            $letra = $mensagem_not[0];
            $letra = mb_strtoupper($letra, 'UTF-8');
            $mensagem_not[0] = $letra;

            try {
                $obmsg->enviarMensagem($telefone, "Caríssimo(a), foi emitido o seguinte despacho para o seu processo de inscrição: $mensagem_not.");
                if ($email != null && $email != '') {
                    $ob->mailDespacho($email, $nome, $mensagem_not, $inscricao_adv->data_despacho);
                }
            } catch (\Throwable $th) {

            }

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "Processo alterado para indeferido com a seguinte mensagem: $inscricao_adv->texto_despacho", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Alterou o estado do processo ($inscricao_adv->codigo) para indeferido com a seguinte mensagem: $inscricao_adv->texto_despacho", 'user', $inscricao_adv->id);
            ActividadesistemaController::historico_processo("O processo foi alterado para indeferido com a seguinte mensagem: $inscricao_adv->texto_despacho", $registo->id);


        } else {

            $registo->estado = 'em tratamento';
            $registo->save();

            $inscricao_adv->despacho = null;
            $inscricao_adv->estado = 'em tratamento';
            $inscricao_adv->data_despacho = null;
            $inscricao_adv->data_remessa_cn = null;
            $inscricao_adv->acto_pretendido = 'Indicação de Patrono';
            $inscricao_adv->save();

            $est_patrono = Estagiariospatrono::where('inscricao_advogado_id', $inscricao_adv->id)
                ->where('patrono_id', $inscricao_adv->patrono_id)
                ->first();

            if ($est_patrono) {
                $est_patrono->delete();
                $inscricao_adv->patrono_id = null;
                $inscricao_adv->save();
            }

            // notifica o advogado por SMS
            $obmsg = new OmbalaController();
            $ob = new MailController();
            $telefone = $registo->telefone;
            $email = $inscricao_adv->email;
            $nome = $registo->proveniencia;

            try {
                $obmsg->enviarMensagem($telefone, "Caríssimo(a), o seu processo de inscrição está pendente, aguardando indicação de patrono.");
            } catch (\Throwable $th) {

            }

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "Processo alterado para a situação de indicação de patrono.", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Alterou o estado do processo ($inscricao_adv->codigo) para indicação de patrono.", 'user', $inscricao_adv->id);
            ActividadesistemaController::historico_processo("O processo foi alterado para a situação de indicação de patrono.", $registo->id);

        }

        return 'sucesso';

    }

    public function registo_retornarmesa_update(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");
        $selecionados = $request->selecionados;
        // dd($request->all());

        foreach ($selecionados as $item) {

            date_default_timezone_set("Africa/Luanda");

            $inscricao_adv = Inscricaoadvogado::find($item);
            $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

            $registo->estado = 'em tratamento';
            $registo->save();

            $inscricao_adv->estado = 'Sobre a mesa do Presidente';
            $inscricao_adv->data_remessa_cn = null;
            $inscricao_adv->data_despacho = null;
            $inscricao_adv->save();

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "Processo retornado à mesa do Presidente", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Retornou o processo para a mesa do Presidente", 'user', $inscricao_adv->id);
            ActividadesistemaController::historico_processo("O processo foi retornado para a mesa do Presidente", $registo->id);

        }

        return 'sucesso';

    }

    public function dados_pessoais_candidato_update(Request $request)
    {

        $inscricao_adv = Inscricaoadvogado::find($request->inscricao_id);
        $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

        // verifica se o número do bilhete já existe
        $existe = Inscricaoadvogado::where('num_bilhete', $request->num_bilhete)
            ->where('id', '!=', $inscricao_adv->id)
            ->first();
        if ($existe) {
            return 'bilhete';
        }

        $existe = Pessoa::where('num_documento', $request->num_bilhete)->first();
        if ($existe) {
            return 'bilhete';
        }

        date_default_timezone_set("Africa/Luanda");

        $registo->telefone = $request->telefone1;
        $registo->telefone2 = $request->telefone2;
        $registo->proveniencia = $request->nome;
        $registo->save();

        $inscricao_adv->email = strtolower($request->email);
        $inscricao_adv->sexo = $request->sexo;
        $inscricao_adv->telefone1 = $request->telefone1;
        $inscricao_adv->telefone2 = $request->telefone2;
        $inscricao_adv->num_bilhete = $request->num_bilhete;
        $inscricao_adv->save();

        // regista actividade no sistema
        ActividadesistemaController::inserir(Auth::id(), "Actualização dos dados pessoais do requerente", 'registo-entrada', $registo->id);
        ActividadesistemaController::inserir(Auth::id(), "Fez a actualização dos dados pessoais do requerente", 'user', $inscricao_adv->id);

        return 'sucesso';

    }


    public function registoadicional_ceduladisponivel(Request $request)
    {

        $inscricao_adv = Inscricaoadvogado::find($request->inscricao_id);
        $registo = Registoentrada::find($inscricao_adv->registo_entrada_id);

        // verifica se o número da cédula já existe
        if ($inscricao_adv->tipo_processo_id == 3) {
            $existe = Advogado::where('categoria', 'Estagiario')->where('num_estagiario', $request->numero_cedula)->first();
            if ($existe) {
                return 'duplicado';
            }
        }

        if (($request->num_bilhete == '' || $request->num_bilhete == null) && ($inscricao_adv->num_bilhete == null || $inscricao_adv->num_bilhete == '')) {
            return 'bilhete';
        }

        if ($inscricao_adv->tipo_processo_id == 2) {
            $existe = Advogado::where('categoria', 'Advogado')->where('num_associado', $request->numero_cedula)->first();
            if ($existe) {
                return 'duplicado';
            }
        }

        if ($inscricao_adv->tipo_processo_id == 3) {
            $patrono = Patrono::find($inscricao_adv->patrono_id);
            if ($patrono == null) {
                return 'sem patrono';
            }
        }

        date_default_timezone_set("Africa/Luanda");

        $registo->estado = 'deferido';
        $registo->save();

        // $data = Carbon::createFromFormat('d/m/Y', $request->data_emissao_cedula);
        // $data = $data->format('Y-m-d');

        $inscricao_adv->numero_cedula = $request->numero_cedula;
        $inscricao_adv->cedula_disponivel = $request->cedula_disponivel;
        $inscricao_adv->sexo = $request->sexo;
        $inscricao_adv->data_emissao_cedula = $request->data_emissao_cedula;
        $inscricao_adv->num_bilhete = $request->num_bilhete;
        $inscricao_adv->estado = 'aguarda cerimonia';
        $inscricao_adv->save();

        // insere na tabela de pessoa
        $pessoa = Pessoa::create([
            'nome' => mb_strtoupper($registo->proveniencia, 'UTF-8'),
            'num_documento' => $inscricao_adv->num_bilhete,
            'email' => strtolower($inscricao_adv->email),
            'telefone1' => $inscricao_adv->telefone1,
            'telefone2' => $inscricao_adv->telefone2,
            'documento' => 'Bilhete de Identidade',
            'genero' => $inscricao_adv->sexo
        ]);

        // insere na tabela dos advogados
        $advogado = Advogado::create([
            'categoria' => $inscricao_adv->tipo_processo_id == 3 ? 'Estagiario' : 'Advogado',
            'nome_profissional' => $pessoa->nome,
            'num_associado' => $inscricao_adv->tipo_processo_id == 3 ? null : $inscricao_adv->numero_cedula,
            'num_estagiario' => $inscricao_adv->tipo_processo_id == 2 ? null : $inscricao_adv->numero_cedula,
            'pessoa_id' => $pessoa->id,
            'hash' => Str::uuid(),
            'estado' => 'Aguarda Cerimónia',
            'data_inscricao_oaa' => $inscricao_adv->tipo_processo_id == 3 ? null : $inscricao_adv->data_emissao_cedula,
            'data_inscricao_estagiario' => $inscricao_adv->tipo_processo_id == 2 ? null : $inscricao_adv->data_emissao_cedula
        ]);

        $advogado->codigo = 'CPL' . $advogado->id;
        $advogado->municipio_id = $inscricao_adv->municipio_id;
        $advogado->endereco_escritorio = $inscricao_adv->endereco_escritorio;
        $advogado->save();

        $inscricao_adv->advogado_id = $advogado->id;
        $inscricao_adv->save();

        if ($inscricao_adv->tipo_processo_id == 3) {
            $patrono = Patrono::find($inscricao_adv->patrono_id);
            if ($patrono) {

                $advogado->nome_patrono = $patrono->getadvogado->getpessoa->nome;
                $advogado->email_patrono = $patrono->getadvogado->getpessoa->email;
                $advogado->telefone_patrono = $patrono->getadvogado->getpessoa->telefone1;
                $advogado->nome_escritorio = $patrono->getadvogado->nome_escritorio;
                $advogado->save();

                $est_pat = Estagiariospatrono::where('patrono_id', $inscricao_adv->patrono_id)
                    ->where('inscricao_advogado_id', $inscricao_adv->id)
                    ->first();

                if ($est_pat) {
                    $est_pat->estagiario_id = $advogado->id;
                    $est_pat->save();
                }

            } else {
                return 'sem patrono';
            }
        }

        if ($inscricao_adv->tipo_processo_id == 2) {
            // processo para verificar se tem patrono associado e remover da lista do patrono
        }

        // notifica o advogado por SMS
        $obmsg = new OmbalaController();
        $ob = new MailController();
        $telefone = $inscricao_adv->telefone1;
        $email = strtolower($inscricao_adv->email);
        $nome = $pessoa->nome;

        if ($inscricao_adv->cedula_disponivel == 'Sim') {

            try {
                $obmsg->enviarMensagem($telefone, "Caríssimo(a), saudações. A sua cédula já está disponível, mas deverá aguardar pela cerimónia de entrega.");
                if ($email != null && $email != '') {
                    // $ob->mailDespacho($email, $nome, $mensagem, $inscricao_adv->data_despacho);
                }
            } catch (\Throwable $th) {

            }

            // regista actividade no sistema
            ActividadesistemaController::inserir(Auth::id(), "A cédula já está disponível, aguardando a data de cerimónia de entrega", 'registo-entrada', $registo->id);
            ActividadesistemaController::inserir(Auth::id(), "Fez o registo da disponibilidade da cédula e aguardando a cerimónia de entrega", 'user', $inscricao_adv->id);

        }

        return 'sucesso';

    }

    public function registo_despacho_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $inscricao_advogado = Inscricaoadvogado::find($request->inscricao_advogado_id);
        $registo = Registoentrada::find($request->registo_entrada_id);

        if ($request->despacho == 'Deferido') {

            $inscricao_advogado->texto_despacho = "";
            $inscricao_advogado->despacho = $request->despacho;
            $inscricao_advogado->data_despacho = null;
            $inscricao_advogado->save();

            $registo->estado = 'deferido';
            $registo->save();

            $telefone = $inscricao_advogado->telefone1;
            // $obmsg = new OmbalaController();
            // $obmsg->enviarMensagem($telefone, "Caríssimo(a), o seu processo de inscrição foi despachado como Deferido.");

            $msg = "Processo de inscrição despachado como $request->despacho.";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo->id);
            ActividadesistemaController::historico_processo("O processo de inscrição foi despachado como $request->despacho", $registo->id);

        } else if ($request->despacho == 'Indeferido') {

            $inscricao_advogado = Inscricaoadvogado::find($request->inscricao_advogado_id);
            $inscricao_advogado->observacao = $request->mensagem_despacho;
            $inscricao_advogado->texto_despacho = $request->mensagem_despacho;
            $inscricao_advogado->despacho = $request->despacho;
            $inscricao_advogado->estado = 'em tratamento';
            $inscricao_advogado->data_despacho = $request->data_despacho;
            $inscricao_advogado->save();

            $nome = $registo->proveniencia;
            $email = $inscricao_advogado->email;
            $telefone = $inscricao_advogado->telefone1;
            $data_despacho = $request->data_despacho;
            $ob = new MailController();
            $obmsg = new OmbalaController();

            $mensagem_not = $inscricao_advogado->texto_despacho;
            $letra = $mensagem_not[0];
            $letra = mb_strtoupper($letra, 'UTF-8');
            $mensagem_not[0] = $letra;

            try {
                $obmsg->enviarMensagem($telefone, "Caríssimo(a), foi emitido o seguinte despacho para o seu processo de inscrição: " . $mensagem_not);
                if ($email != null && $email != '') {
                    $ob->mailDespacho($email, $nome, $mensagem_not, $data_despacho);
                }
            } catch (\Throwable $th) {

            }

            $msg = "Processo de inscrição despachado como $request->despacho, com a seguinte mensagem: $request->mensagem_despacho.";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo->id);
            ActividadesistemaController::historico_processo("O processo de inscrição foi despachado como $request->despacho, com a seguinte mensagem: $request->mensagem_despacho", $registo->id);

        } else if ($request->despacho == 'Sobre a mesa do Presidente') {

            $inscricao_advogado = Inscricaoadvogado::find($request->inscricao_advogado_id);
            $inscricao_advogado->texto_despacho = "";
            $inscricao_advogado->observacao = "";
            $inscricao_advogado->despacho = null;
            $inscricao_advogado->estado = 'Sobre a mesa do Presidente';
            $inscricao_advogado->data_despacho = null;
            $inscricao_advogado->save();

            $nome = $registo->proveniencia;
            $email = $inscricao_advogado->email;
            $telefone = $inscricao_advogado->telefone1;
            $data_despacho = $request->data_despacho;
            // $ob = new MailController();
            // $obmsg = new OmbalaController();
            // $mensagem = "Caríssimo(a), foi sanada a irregularidade do seu processo e a mesma foi remetida à mesa do Sr. Presidente do CPL.";

            $msg = "Processo de inscrição remetido à mesa do Sr. Presidente do CPL.";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo->id);
            ActividadesistemaController::historico_processo("Foi sanada a irregularidade do seu processo e a mesma foi remetida à mesa do Sr. Presidente do CPL", $registo->id);

        }

        $msg = "Registou a emissão de despacho para o processo de inscrição como $request->despacho.";
        ActividadesistemaController::inserir(Auth::id(), $msg, 'user', $registo->id);

        return 'sucesso';

    }

    // verificar actividades e notificações relacionadas a esta função
    public function actualizar_despacho_post(Request $request)
    {

        date_default_timezone_set("Africa/Luanda");

        $inscricao_advogado = Inscricaoadvogado::find($request->inscricao_advogado_id);
        $registo_inscricao_old = Inscricaoadvogado::where('registo_entrada_id', $request->registo_entrada_id)->first();
        if ($registo_inscricao_old->data_remessa_cn != $request->data_remessa_cn && $request->data_remessa_cn != null) {

            $inscricao_advogado->data_remessa_cn = $request->data_remessa_cn;
            $inscricao_advogado->save();
            $msg = "Actualizou a data de remessa para o CN ($request->data_remessa_cn).";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo_inscricao_old->id);

        }
        if ($registo_inscricao_old->data_emissao_cedula != $request->data_emissao_cedula && $request->data_emissao_cedula != null) {

            $inscricao_advogado->data_emissao_cedula = $request->data_emissao_cedula;
            $inscricao_advogado->save();
            $msg = "Actualizou a data de emissão da cédula ($request->data_emissao_cedula).";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo_inscricao_old->id);
        }
        if ($registo_inscricao_old->numero_cedula != $request->numero_cedula && $request->numero_cedula != null) {

            $inscricao_advogado->numero_cedula = $request->numero_cedula;
            $inscricao_advogado->save();
            $msg = "Actualizou o número da cédula ($request->numero_cedula).";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo_inscricao_old->id);
        }
        if ($registo_inscricao_old->cedula_disponivel != $request->cedula_disponivel && $request->cedula_disponivel != null) {

            $inscricao_advogado->cedula_disponivel = $request->cedula_disponivel;
            $inscricao_advogado->save();
            $msg = "Actualizou o estado de disponibilidade da cédula. Cédula disponível: $request->cedula_disponivel.";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo_inscricao_old->id);
        }
        if ($registo_inscricao_old->data_cerimonia != $request->data_cerimonia && $request->data_cerimonia != null) {

            $inscricao_advogado->data_cerimonia = $request->data_cerimonia;
            $inscricao_advogado->save();
            $msg = "Actualizou a data da cerimónia ($request->data_cerimonia).";
            ActividadesistemaController::inserir(Auth::id(), $msg, 'registo-entrada', $registo_inscricao_old->id);

        }

        return 'sucesso';

    }

    public function getDataInscricaoAdvogadoById($id)
    {
        $inscricao = Inscricaoadvogado::with(['getregistoentrada', 'getconselheiro', 'patrono'])->findOrFail($id);
        return response()->json($inscricao);
    }

    public function getAdvogadoById($id)
    {
        $advogado = Advogado::with(['getpessoa', 'getmunicipio'])->findOrFail($id);
        $patrono = $adv_patrono = null;
        if ($advogado->categoria == 'Estagiario') {
            $est_patrono = Estagiariospatrono::where('estagiario_id', $advogado->id)->first();
            if ($est_patrono) {
                $patrono = Patrono::with(['getadvogado'])->findOrFail($est_patrono->patrono_id);
                if ($patrono) {
                    $adv_patrono = Advogado::with(['getpessoa', 'getmunicipio'])->findOrFail($patrono->advogado_id);
                }
            }
        }

        return response()->json([
            $advogado,
            $patrono,
            $adv_patrono
        ]);
    }

    public function getPedidoIntervencaoById($id)
    {
        $pedido = Pedidointervencao::with(['getadvogado', 'getmunicipio'])->findOrFail($id);
        $pessoa = null;
        $municipio = null;
        if ($pedido->advogado_id != null) {
            $pessoa = $pedido->getadvogado->getpessoa;
            $municipio = $pedido->getadvogado->getmunicipio;
        }

        return response()->json([
            $pedido,
            $pessoa,
            $municipio
        ]);
    }

    public function getAdvogadoByData($tipo_p, $numero_p, $categoria_p)
    {

        $advogado = null;

        if ($tipo_p == 'cedula') {

            // pesquisar pela cédula e categoria
            if ($categoria_p == 'Advogado') {
                $advogado = Advogado::with(['getpessoa', 'getmunicipio'])
                    ->where('num_associado', $numero_p)->first();
                return response()->json($advogado);
            } else {
                $advogado = Advogado::with(['getpessoa', 'getmunicipio'])
                    ->where('num_estagiario', $numero_p)->first();
                return response()->json($advogado);
            }

        } else {

            // pesquisar pelo número do bilhete
            $bilhete = strtoupper($numero_p);
            $pessoa = Pessoa::where('num_documento', $bilhete)->first();
            if ($pessoa) {
                $advogado = Advogado::with(['getpessoa', 'getmunicipio'])->where('pessoa_id', $pessoa->id)->first();
                return response()->json($advogado);
            }
            return response()->json(null);
        }

    }

    public function getHistoricoProcesso($id)
    {
        $historico = Historicosistema::join('users', 'users.id', 'historico_sistema.user_id')
            ->join('pessoa', 'pessoa.id', 'users.pessoa_id')
            ->where('historico_sistema.destino', 'registo-entrada')
            ->where('historico_sistema.destino_id', $id)
            ->select('historico_sistema.*', 'pessoa.nome')
            ->orderBy('historico_sistema.id', 'desc')
            ->get();

        return response()->json($historico);
    }

    public function getDetalhesProcesso($id_registo)
    {

        $registo = Registoentrada::with(['gettipoprocesso', 'getmunicipio'])->find($id_registo);
        $processo_inscricao = Inscricaoadvogado::with(['getconselheiro', 'patrono'])->where('registo_entrada_id', $id_registo)->first();

        $conselheiro = null;
        $patrono = null;
        $patrono_advogado = null;
        $aj = null;

        if ($processo_inscricao != null) {

            if ($processo_inscricao->conselheiro_id != null) {
                $conselheiro = $processo_inscricao->getconselheiro->getpessoa;
            }

            $patrono = null;
            $patrono_advogado = null;
            if ($processo_inscricao->patrono_id != null) {
                $patrono = Patrono::with(['getadvogado', 'getmunicipio'])->find($processo_inscricao->patrono_id);
                if ($patrono->advogado_id != null) {
                    $patrono_advogado = Advogado::with(['getpessoa', 'getmunicipio'])->find($patrono->advogado_id);
                }
            }

        }

        if ($registo->tipo_processo_id == 1) {
            $pedido = Pedidoassistencia::where('registo_entrada_id', $registo->id)->first();
            if ($pedido) {
                $aj = $pedido;
            }
        }

        return response()->json([
            $registo,
            $processo_inscricao,
            $conselheiro,
            $patrono,
            $patrono_advogado,
            $aj
        ]);

    }

    public function getConsultaHistoricoProcesso($numero)
    {

        $registo = Registoentrada::where('codigo', $numero)->first();
        if ($registo) {
            $historico = Historicoprocesso::where('registoentrada_id', $registo->id)->get();
            return response()->json($historico);
        }
        return response()->json(null);

    }

    public function getPatronoById($id)
    {
        $patrono = Patrono::with(['getadvogado', 'getmunicipio'])->findOrFail($id);
        return response()->json($patrono);
    }

    public function getEstagiariosPatrono($id)
    {
        $estagiarios = Estagiariospatrono::with(['getpatrono', 'getestagiario', 'getinscricao'])
            ->where('patrono_id', $id)->get();
        return response()->json($estagiarios);
    }

    public function getLinhaEstagiariosPatrono($id)
    {
        $estagiarios = Estagiariospatrono::find($id);

        $nome = '';
        $cedula = '';
        $categoria = '';
        $estado = '';


        if ($estagiarios->estagiario_id != null) {
            $nome = $estagiarios->getestagiario->getpessoa->nome;
            $categoria = $estagiarios->getestagiario->categoria;
            $cedula = $estagiarios->getestagiario->num_estagiario;
            if ($categoria == 'Advogado') {
                $cedula = $estagiarios->getestagiario->num_associado;
            }
            $estado = $estagiarios->estado;
        } else if ($estagiarios->inscricao_advogado_id != null) {
            $nome = $estagiarios->getinscricao->getregistoentrada->proveniencia;
            $categoria = 'Estagiario';
            $cedula = '----';
            $estado = $estagiarios->estado;
        } else {
            $nome = $estagiarios->nome_estagiario;
            $categoria = 'Estagiario';
            $cedula = '----';
            $estado = $estagiarios->estado;
        }

        return [
            'nome' => $nome,
            'categoria' => $categoria,
            'cedula' => $cedula,
            'estado' => $estado
        ];



    }

    public function validar_declaracao_post(Request $request)
    {

        return $this->validar_declaracao($request->num_bilhete, $request->codigo_validacao);

    }

    public function validar_declaracao($bilhete, $codigo)
    {

        $num_bilhete = $bilhete;
        $codigo_validacao = $codigo;

        $existe = Inscricaoadvogado::whereRaw('BINARY codigo_valid_dec = ?', [$codigo_validacao])->first();
        if ($existe != null) {
            return [
                'status' => 'repetido',
                'msg' => 'O código de validação informado já foi utilizado'
            ];
        }

        $dados = [
            "bilhete" => $num_bilhete,
            "codigo_validacao" => $codigo_validacao
        ];

        $data = json_encode($dados);
        $curl = curl_init();
        $httpHeader = [
            "Accept: application/json",
            "Content-Type: application/json",
        ];

        $opts = [
            CURLOPT_URL => "https://fio.cef-oaa.org/api/validatedeclaration",
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $httpHeader,
            CURLOPT_POSTFIELDS => $data
        ];

        curl_setopt_array($curl, $opts);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        return (json_decode($response));

    }

    public function documento_despacho($hash_inscricao)
    {

        $inscricao_advogado = Inscricaoadvogado::where('hash', $hash_inscricao)->first();
        $registo = Registoentrada::find($inscricao_advogado->registo_entrada_id);


        // processo de emissão de documento de despacho
        $meses = [
            '01' => 'Janeiro',
            '02' => 'Fevereiro',
            '03' => 'Março',
            '04' => 'Abril',
            '05' => 'Maio',
            '06' => 'Junho',
            '07' => 'Julho',
            '08' => 'Agosto',
            '09' => 'Setembro',
            '10' => 'Outubro',
            '11' => 'Novembro',
            '12' => 'Dezembro'
        ];


        $data_emissao[0] = date("d");
        $data_emissao[1] = $meses[date("m")];
        $data_emissao[2] = date("Y");

        $texto = $inscricao_advogado->texto_despacho;
        $letra = $texto[0];
        $letra = mb_strtoupper($letra, 'UTF-8');
        $texto[0] = $letra;

        $pdf = Pdf::loadView('documents-pdf.documento-despacho', [
            'nome_requerente' => $registo->proveniencia,
            'data_despacho' => $inscricao_advogado->data_despacho,
            'mensagem_despacho' => $texto,
            'data' => $data_emissao
        ]);

        return $pdf->stream();

    }

    public function trata_bd_antiga()
    {

        $dados = DB::select('select * from registos2026');

        foreach ($dados as $dado) {

            set_time_limit(0);

            date_default_timezone_set("Africa/Luanda");
            $numero = Registoentrada::whereYear('created_at', now()->year)->count() + 1;

            $titulo = '';
            $proveniencia = '';
            $tipo_processo_id = 1;
            if (str_contains($dado->proveniencia, '(')) {
                $partes = explode('(', $dado->proveniencia);
                $proveniencia = trim($partes[0]);
                $partes = explode(')', $partes[1]);
                $titulo = trim($partes[0]);
            } else {
                $proveniencia = $dado->proveniencia;
                $titulo = 'Cidadão';
            }

            if (str_contains($dado->assunto, 'Inscrição para Advogado')) {
                $tipo_processo_id = 2;
            } else if (str_contains($dado->assunto, 'Pedido de AJ')) {
                $tipo_processo_id = 1;
            } else if (str_contains($dado->assunto, 'Reinscrição')) {
                $tipo_processo_id = 2;
            } else if (str_contains($dado->assunto, 'Solicitação de Declaração')) {
                $tipo_processo_id = 5;
            } else if (str_contains($dado->assunto, 'mudança de patrono')) {
                $tipo_processo_id = 6;
            } else {
                $tipo_processo_id = 4;
            }

            $registo = Registoentrada::create([
                'assunto' => $dado->assunto,
                'proveniencia' => $proveniencia,
                'data_entrada' => $dado->data_entrada,
                'titulo' => $titulo,
                'tipo_processo_id' => $tipo_processo_id,
                'destinatario' => 'CPL-OAA',
                'tipo_documento' => 'Requerimento',
                'user_id' => 4055
            ]);

            $registo->hash = md5($registo->created_at . $registo->id . $registo->user_id);
            $registo->numero = $numero;
            $registo->save();
            $registo->codigo = "$numero/" . now()->year;
            $registo->created_at = $dado->data_bd != null ? $dado->data_bd : '2026-01-12 12:00:00';
            $registo->save();

        }
    }

    public function trata_patronos()
    {

        dd('stop');
        $dados = DB::select('select * from patronos_old where feito = 0');

        foreach ($dados as $dado) {

            set_time_limit(0);
            date_default_timezone_set("Africa/Luanda");

            if ($dado->nome_patrono != null && $dado->nome_patrono != '' && $dado->nome_patrono != '??') {

                // pega todas linhas deste patrono
                $linhas_patrono = DB::select("select * from patronos_old where nome_patrono = '$dado->nome_patrono'");
                $contador = 0;

                // dd($linhas_patrono);

                foreach ($linhas_patrono as $linha) {

                    if ($linha->feito == 0) {

                        if ($contador == 0) {
                            // cadastra patrono
                            $advogado_id = null;
                            $existe = Pessoa::where('nome', $linha->nome_patrono)->first();
                            if ($existe != null) {
                                $advogado = Advogado::where('pessoa_id', $existe->id)->first();
                                if ($advogado) {
                                    $advogado_id = $advogado->id;
                                }
                            }

                            $patrono = Patrono::create([
                                'nome' => $advogado_id == null ? $dado->nome_patrono : null,
                                'hash' => Str::uuid(),
                                'advogado_id' => $advogado_id,
                                'user_id' => 1
                            ]);

                            echo "Patrono: $patrono->id - $patrono->nome <br><br>";
                        }

                        // verifica se o estagiario dele já existe

                        if ($linha->nome_advogado_estagiario != null && $linha->nome_advogado_estagiario != '' && $linha->nome_advogado_estagiario != '??') {

                            $estagiario_id = null;
                            $existe = null;
                            $estado = 'frequenta';

                            $existe = Pessoa::where('nome', $linha->nome_advogado_estagiario)->first();
                            if ($existe != null) {
                                $advogado = Advogado::where('pessoa_id', $existe->id)->first();
                                if ($advogado != null) {
                                    $estagiario_id = $advogado->id;
                                    if ($advogado->num_associado != null) {
                                        $estado = 'terminado';
                                    }
                                }
                            }

                            $est_patrono = Estagiariospatrono::create([
                                'estagiario_id' => $estagiario_id,
                                'nome_estagiario' => $estagiario_id == null ? $linha->nome_advogado_estagiario : null,
                                'patrono_id' => $patrono->id,
                                'estado' => $estado,
                                'user_id' => 1
                            ]);
                        }

                        DB::update("update patronos_old set feito = 1 where id = $linha->id");
                    }

                    $contador++;
                }

            }

        }
    }

    public function trata_patronos_2()
    {

        $dados = Patrono::whereNull('advogado_id')->get();

        foreach ($dados as $dado) {

            set_time_limit(0);
            date_default_timezone_set("Africa/Luanda");

            // cadastra pessoa
            $pessoa = Pessoa::create([
                'nome' => mb_strtoupper($dado->nome, 'UTF-8'),
                'documento' => 'Bilhete de Identidade'
            ]);

            $conta = Advogado::count() + 1;

            // cadastra advogado
            $advogado = Advogado::create([
                'pessoa_id' => $pessoa->id,
                'categoria' => 'Advogado',
                'nome_profissional' => mb_strtoupper($dado->nome, 'UTF-8'),
                'codigo' => "CPL$conta",
                'hash' => Str::uuid(),
                'estado' => 'Registado'
            ]);

            // actualiza patrono
            $dado->advogado_id = $advogado->id;
            $dado->nome = null;
            $dado->save();

            echo "Patrono: $dado->id - $dado->nome <br><br>";

        }
    }

    public function trata_patronos_3()
    {

        $dados = Estagiariospatrono::where('estado', 'terminado')->get();

        $conta = 0;
        foreach ($dados as $dado) {

            $res = Advogado::find($dado->estagiario_id);
            if ($res->categoria == 'Estagiario') {
                if ($res->num_associado == '' || $res->num_associado == null || $res->num_associado == 'NULL') {
                    $dado->estado = 'frequenta';
                    $dado->save();
                    echo $res->getpessoa->nome . '<br><br>';
                }
            } else if ($res->categoria == 'Advogado') {
                if ($res->num_associado == '' || $res->num_associado == null || $res->num_associado == 'NULL') {
                    $dado->estado = 'frequenta';
                    $dado->save();
                    echo $res->getpessoa->nome . '<br><br>';
                }
            }

            $conta++;

        }
    }

    public function trata_advogados_especificar()
    {

        $dados = Advogado::where('categoria', 'Por especificar')->get();
        $conta = 0;

        foreach ($dados as $dado) {

            if ($dado->num_estagiario != '' && $dado->num_estagiario != null && $dado->num_estagiario != 'NULL') {
                $dado->categoria = 'Estagiario';
                $dado->save();
                echo $conta . ' Estagiario <br><br>';
            }

            if ($dado->num_associado != '' && $dado->num_associado != null && $dado->num_associado != 'NULL') {
                $dado->categoria = 'Advogado';
                $dado->save();
                echo $conta . ' Advogado <br><br>';
            }



            $conta++;

        }
    }

}

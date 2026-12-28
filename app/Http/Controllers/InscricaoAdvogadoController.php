<?php

namespace App\Http\Controllers;

use App\Models\Casoespecial;
use App\Models\Inscricaoadvogado;
use App\Models\Platform\Advogado;
use App\Models\Registoentrada;
use Auth;
use Illuminate\Http\Request;
use Str;

class InscricaoAdvogadoController extends Controller
{

    public function detele_grupo_post(Request $request)
    {
        date_default_timezone_set("Africa/Luanda");
        $selecionados = $request->selecionados;

        foreach ($selecionados as $linha) {

            $i = Inscricaoadvogado::find($linha);
            $r = Registoentrada::find($i->registo_entrada_id);
            $codigo = $i->codigo;

            ActividadesistemaController::inserir(Auth::id(), "O processo de inscrição ($codigo) foi excluído da base de dados.", 'registo-entrada', $r->id);
            ActividadesistemaController::historico_processo("O processo de inscrição ($codigo) foi excluído da base de dados.", $r->id);

            $i->delete();
            $r->delete();
        }

        return 'sucesso';
    }

    public function consulta_processo_inscricao(Request $request)
    {
        $codigo = $request->codigo;
        $inscricao = Inscricaoadvogado::where('codigo', $codigo)->first();
        if ($inscricao) {
            $registo = Registoentrada::find($inscricao->registo_entrada_id);
            $estado = $inscricao->estado;
            if ($estado == 'em tratamento' && $inscricao->acto_pretendido == 'Indicação de Patrono') {
                $estado = 'Indicação de Patrono';
            } else if ($estado == 'Sobre a mesa do Presidente' && $inscricao->acto_pretendido == 'Indicação de Patrono') {
                $estado = 'Indicação de Patrono';
            } else if ($estado == 'em tratamento' && $inscricao->despacho == 'Indeferido') {
                $estado = 'Indeferido';
            } else if ($estado == 'em tratamento' && $inscricao->tipo_processo_id == 2 && $inscricao->estado_distribuicao == 'Por Distribuir') {
                $estado = 'Mapa de Distribuição';
            }
            return response()->json([
                'codigo' => 200,
                'mensagem' => 'O processo foi encontrado.',
                'processo' => $inscricao,
                'registo' => $registo,
                'estado' => $estado
            ], 200);
        } else {
            return response()->json([
                'codigo' => 500,
                'mensagem' => 'O processo não foi encontrado.'
            ], 500);
        }
    }


    public function novo_codigo()
    {

        $inscricoes = Inscricaoadvogado::all();
        foreach ($inscricoes as $linha) {

            set_time_limit(0);

            $codigo = $linha->codigo;
            $new_codigo = '';
            if (str_contains($codigo, 'IA') == false) {
                if ($linha->tipo_processo_id == 2) {

                    $new_codigo = $linha->numero . 'IA/2026';
                    $linha->codigo = $new_codigo;
                    $linha->save();

                } else if ($linha->tipo_processo_id == 3) {

                    $new_codigo = $linha->numero . 'IAE/2026';
                    $linha->codigo = $new_codigo;
                    $linha->save();

                } else {

                    echo $linha->id . 'outro tipo de processo<br><br>';

                }
            }
        }

    }

    public function getInscricaoByCodigo($tipo_caso, $id_registo)
    {

        $referencia = str_replace("-", "/", $id_registo);
        if ($tipo_caso == 'processo_inscricao') {
            $inscricao = Inscricaoadvogado::with([
                'getregistoentrada'
            ])
                ->where('codigo', $referencia)
                ->where('ecaso_especial', 'Não')
                ->first();

            if ($inscricao) {
                return [
                    'success' => true,
                    'data' => $inscricao
                ];
            } else {
                return [
                    'success' => false,
                    'data' => null
                ];
            }
        } else if ($tipo_caso == 'cedula_advogado') {
            $advogado = Advogado::with([
                'getpessoa'
            ])
                ->where('ecaso_especial', 'Não')
                ->where('num_associado', $referencia)->first();
            if ($advogado) {
                return [
                    'success' => true,
                    'data' => $advogado
                ];
            } else {
                return [
                    'success' => false,
                    'data' => null
                ];
            }
        } else if ($tipo_caso == 'cedula_estagiario') {
            $advogado = Advogado::with([
                'getpessoa'
            ])
                ->where('ecaso_especial', 'Não')
                ->where('num_estagiario', $referencia)->first();
            if ($advogado) {
                return [
                    'success' => true,
                    'data' => $advogado
                ];
            } else {
                return [
                    'success' => false,
                    'data' => null
                ];
            }
        } else {
            return [
                'success' => false,
                'data' => null
            ];
        }


    }

    public function insertCasoEspecial(Request $request)
    {

        if ($request->tipo_caso == 'processo_inscricao') {
            $inscricao = Inscricaoadvogado::find($request->inscricao_id);
            $casoe = Casoespecial::create([
                'hash' => Str::uuid(),
                'observacao' => $request->observacao,
                'user_id' => Auth::id(),
                'registo_entrada_id' => $inscricao->registo_entrada_id,
                'inscricao_id' => $inscricao->id,
                'advogado_id' => null,
                'tipo_caso' => $request->tipo_caso,
                'estado' => 'ativo',
            ]);

            $inscricao->ecaso_especial = 'Sim';
            $inscricao->save();
        } else {
            $advogado = Advogado::find($request->inscricao_id);
            $casoe = Casoespecial::create([
                'hash' => Str::uuid(),
                'observacao' => $request->observacao,
                'user_id' => Auth::id(),
                'registo_entrada_id' => null,
                'inscricao_id' => null,
                'advogado_id' => $advogado->id,
                'tipo_caso' => $request->tipo_caso,
                'estado' => 'ativo',
            ]);

            $advogado->ecaso_especial = 'Sim';
            $advogado->save();
        }

        return 'sucesso';
    }

}

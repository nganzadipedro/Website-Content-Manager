<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-10">
                            <h3 class="h1">Listagem dos Casos Especiais</h3>
                            <input type="hidden" value="{{ Auth::user()->id }}" id="user_id">
                            <a id="btn-retirar-cn" class="btn btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-forward-up-double">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                    <path d="M11 14l4 -4l-4 -4" />
                                    <path d="M16 14l4 -4l-4 -4" />
                                    <path d="M15 10h-7a4 4 0 1 0 0 8h1" />
                                </svg>Retirar dos casos especiais</a>
                            <a id="btn-adicionar-processo" class="btn btn-info">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="icon icon-tabler icons-tabler-outline icon-tabler-calendar-check">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                    <path d="M11.5 21h-5.5a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v6" />
                                    <path d="M16 3v4" />
                                    <path d="M8 3v4" />
                                    <path d="M4 11h16" />
                                    <path d="M15 19l2 2l4 -4" />
                                </svg> Adicionar Processo</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Page body -->
    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                <div class="col-12">
                    <div class="card">

                        <div class="table-responsive" style="max-height: 550px; overflow: auto; padding: 5px;">
                            <table id="myTable" class="table card-table table-vcenter text-nowrap datatable">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>
                                            <input type="checkbox" id="checkAll">
                                        </th>
                                        <th>Nº Processo</th>
                                        <th>Nº Cédula</th>
                                        <th>Requerente</th>
                                        <th>Observação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($lista as $item)
                                        <tr>

                                            @php

                                                $cedula = '-----';
                                                if ($item->advogado_id != null) {
                                                    $advogado = $item->getadvogado;
                                                    if ($advogado->categoria == 'Estagiario') {
                                                        $cedula = $advogado->num_estagiario;
                                                    } else if ($advogado->categoria == 'Advogado') {
                                                        $cedula = $advogado->num_associado;
                                                    }
                                                }
                                                $requerente = $item->inscricao_id != null ? $item->getregisto->proveniencia : $item->getadvogado->getpessoa->nome;

                                            @endphp

                                            <td>{{$loop->index + 1}}</td>
                                            <td>
                                                <input type="checkbox" class="checkItem" value="{{$item->id}}">
                                            </td>
                                            <td>{{$item->inscricao_id != null ? $item->getinscricao->codigo : '-----'}}</td>
                                            <td>{{$cedula}}</td>
                                            <td>{{$requerente}}</td>
                                            <td>{{$item->observacao}}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="modal-adicionar-processo" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adicionar Processo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @csrf
                    <div class="row">
                        <div class=" col-md-6 col-lg-6 col-12 col-xs-12">
                            <label for="tipo_caso" class="form-label">Tipo</label>
                            <select name="tipo_caso" id="tipo_caso" class="form-select">
                                <option value="processo_inscricao" selected>Processo de Inscrição</option>
                                <option value="cedula_advogado">Cédula de Advogado</option>
                                <option value="cedula_estagiario">Cédula de Advogado Estagiário</option>
                            </select>
                        </div>
                        <div class="col-md-6 col-lg-6 col-12 col-xs-12">
                            <label for="num_processo" class="form-label">Nº Processo / Nº Cédula</label>
                            <input type="text" class="form-control" name="num_processo" id="num_processo">
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class=" col-md-12 col-lg-12 col-12 col-xs-12">
                            <label for="nome_requerente" class="form-label">Nome do Requerente</label>
                            <input type="text" disabled class="form-control" name="nome_requerente"
                                id="nome_requerente">
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class=" col-md-12 col-lg-12 col-12 col-xs-12">
                            <label for="observacao" class="form-label">Observação</label>
                            <textarea name="observacao" id="observacao" class="form-control" rows="3"></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <div class="col-lg-12 col-12">
                            <a id="btn-verificar" class="btn btn-primary mt-4">Verificar</a>
                            <a id="btn-adicionar" class="btn btn-success mt-4">Adicionar</a>
                            <a id="btn-cancelar" class="btn btn-danger mt-4">Cancelar</a>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="modal modal-blur fade" id="modal-detalhes" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detalhes do Processo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class=" alert alert-primary" id="dv-detalhes"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>



    @section('script-aux')
        <script src=" {{ asset('assets/template/src/plugins/src/table/datatable/datatables.js') }}"></script>
        <script src="{{ asset('assets/system/js/casos-especiais.js') }}"></script>
        <script>
            window.avatarUrl = "{{ asset('images/user-icon.png') }}";
            $(document).ready(function () {
                $('#myTable').DataTable({
                    paging: false, // Desabilita a paginação
                    searching: true, // Habilita a barra de pesquisa
                    ordering: false
                });
            });
        </script>
    @endsection
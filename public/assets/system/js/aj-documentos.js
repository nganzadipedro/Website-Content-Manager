
$(document).on('click', '.btn-preview', function () {

    // Pega o data-id do <a> clicado
    let id = $(this).data('id');

    const form = document.createElement("form");
    form.method = "POST";
    form.action = "/system/imprimirpdf-assistencia";
    form.target = "_blank";

    // CSRF
    const csrf = document.createElement("input");
    csrf.type = "hidden";
    csrf.name = "_token";
    csrf.value = document.querySelector('meta[name="csrf-token"]').content;
    form.appendChild(csrf);

    // Dados que quer enviar
    const dados = document.createElement("input");
    dados.type = "hidden";
    dados.name = "hash_registo";
    dados.value = id;
    form.appendChild(dados);

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);

});

$(document).on('click', '.editar', function () {

    $("#pedido_assistencia_id").val("");
    $("#codigo_processo").val("Buscando dados...");
    $("#nome_requerente").val("Buscando dados...");
    $("#advogados_substituidos").val("Buscando dados...");
    $("#instituicao_copia").val("Buscando dados...");

    id = $(this).data("id");
    codigo_processo = $(this).data("codigo");
    nome_requerente = $(this).data("requerente");
    advogados_substituidos = $(this).data("advogadosubst");
    instituicao_copia = $(this).data("insitituicao");

    const modal = new bootstrap.Modal(document.getElementById('modal-editar-informacoes'));
    modal.show();

    setTimeout(function () {
        $("#pedido_assistencia_id").val(id);
        $("#codigo_processo").val(codigo_processo);
        $("#nome_requerente").val(nome_requerente);
        $("#advogados_substituidos").val(advogados_substituidos);
        $("#instituicao_copia").val(instituicao_copia);
    }, 1000);

});

$(document).on('click', '#btn-cancelar', function () {

    const modalElement = document.getElementById('modal-editar-informacoes');
    const modal = bootstrap.Modal.getInstance(modalElement);
    modal.hide();

});

$(document).on('click', '#btn-editar-informacoes', function () {

    const codigo_processo = document.getElementById('codigo_processo').value;
    const nome_requerente = document.getElementById('nome_requerente').value;
    const advogados_substituidos = document.getElementById('advogados_substituidos').value;
    const instituicao_copia = document.getElementById('instituicao_copia').value;
    const pedido_assistencia_id = document.getElementById('pedido_assistencia_id').value;

    if (nome_requerente == '' || nome_requerente == null) {
        sweetAlert({
            type: "warning",
            title: "Aviso!",
            text: "Digite o nome do requerente",
            timer: 4000
        });
    }
    else {

        const formData = new FormData();
        formData.append('codigo_processo', codigo_processo);
        formData.append('nome_requerente', nome_requerente);
        formData.append('advogados_substituidos', advogados_substituidos);
        formData.append('instituicao_copia', instituicao_copia);
        formData.append('pedido_assistencia_id', pedido_assistencia_id);

        Swal.fire({
            title: "Confirmação",
            text: "Tem certeza que deseja actualizar esta informação?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#34c38f",
            cancelButtonColor: "#f46a6a",
            confirmButtonText: "Salvar!",
            cancelButtonText: "Cancelar",
            showLoaderOnConfirm: true,
            preConfirm: function () {
                return $.ajax({
                    url: "/system/assistance-information/update",
                    headers: {
                        'X-CSRF-TOKEN': $('input[name="_token"]').val()
                    },
                    type: "POST",
                    cache: false,
                    contentType: false,
                    processData: false,
                    data: formData,
                    success: function (res) {

                        console.log(res);
                        if (res == 'sucesso') {
                            sweetAlert({
                                type: "success",
                                title: "Sucesso",
                                text: 'Dados actualizados com sucesso!',
                                timer: 3000
                            });

                            window.location.reload();

                        }
                        else if (res == 'nao encontrado') {
                            sweetAlert({
                                type: "warning",
                                title: "Aviso!",
                                text: "Não foi possível actualizar o registo",
                                timer: 4000
                            });
                        }
                    },
                    error: function (error) {
                        sweetAlert({
                            type: "warning",
                            title: "Erro " + error.status,
                            text: 'Erro: ' + error.responseJSON.message,
                            timer: 9000
                        });
                        console.log("Error: " + error.responseJSON.message);
                    }
                });
            }
        });
    }

});

$(document).on('click', '.btn-delete', function () {

    const hash_id = $(this).data("id");
    const formData = new FormData();
    formData.append('hash_id', hash_id);
    csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    if (user_id != 1 && user_id != 4054) {
        sweetAlert({
            type: "warning",
            title: "Aviso!",
            text: "Não tem permissão para excluir registos",
            timer: 4000
        });
    }
    else if (selecionados.length === 0) {
        sweetAlert({
            type: "warning",
            title: "Aviso!",
            text: "Não foi selecionado nenhum processo na tabela de dados",
            timer: 4000
        });
    }
    else {

        Swal.fire({
            title: "Confirmação",
            text: "Tem certeza que deseja excluir este registo?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#34c38f",
            cancelButtonColor: "#f46a6a",
            confirmButtonText: "Sim, excluir!",
            cancelButtonText: "Cancelar",
            showLoaderOnConfirm: true,
            preConfirm: function () {
                return $.ajax({
                    url: "/system/delete-assistencia/post",
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    type: "POST",
                    cache: false,
                    contentType: false,
                    processData: false,
                    data: formData,
                    success: function (res) {

                        if (res == 'sucesso') {
                            sweetAlert({
                                type: "success",
                                title: "Sucesso",
                                text: 'Dados excluídos com sucesso!',
                                timer: 3000
                            });

                            window.location.reload();
                        }
                    },
                    error: function (error) {

                        sweetAlert({
                            type: "warning",
                            title: "Erro " + error.status,
                            text: 'Erro: ' + error.responseJSON.message,
                            timer: 9000
                        });
                        console.log("Error: " + error.responseJSON.message);
                    }
                });
            }
        });

        document.querySelectorAll(".checkItem:checked").forEach(item => {
            selecionados.push(item.value);
        });

    }


});



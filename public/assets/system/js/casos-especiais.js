document.addEventListener("DOMContentLoaded", () => {

    const checkAll = document.getElementById("checkAll");
    const checkItems = document.querySelectorAll(".checkItem");
    const btnVerificar = document.getElementById("btn-verificar");
    const btnAdicionarProcesso = document.getElementById("btn-adicionar-processo");
    const btnAdicionar = document.getElementById("btn-adicionar");
    const btnCancelar = document.getElementById("btn-cancelar");
    let id_processo = 0;

    // ✅ Selecionar / desselecionar todos
    checkAll.addEventListener("change", () => {
        checkItems.forEach(item => {
            item.checked = checkAll.checked;
        });
    });

    // ✅ Se desmarcar um item, desmarca o "todos"
    checkItems.forEach(item => {
        item.addEventListener("change", () => {
            const total = checkItems.length;
            const marcados = document.querySelectorAll(".checkItem:checked").length;

            checkAll.checked = total === marcados;
        });
    });

    btnAdicionarProcesso.addEventListener("click", () => {

        const modal = new bootstrap.Modal(document.getElementById('modal-adicionar-processo'));
        modal.show();

    });

    btnVerificar.addEventListener("click", () => {

        var num_processo = $("#num_processo").val();
        var tipo_caso = $("#tipo_caso").val();


        if (num_processo == '' || num_processo == null) {
            sweetAlert({
                type: "warning",
                title: "Aviso!",
                text: "Digite o nº do processo / nº da cédula",
                timer: 4000
            });
            id_processo = 0;
        }
        else {

            referencia = num_processo.replace("/", "-");

            fetch(`/system/getInscricaoByCodigo/${tipo_caso}/${referencia}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Erro na requisição');
                    }
                    return response.json();
                })
                .then(dados => {

                    if (dados.success == false) {
                        sweetAlert({
                            type: "warning",
                            title: "Aviso!",
                            text: "Não foi encontrado nenhum registo na base de dados",
                            timer: 3000
                        });
                        id_processo = 0;
                        $("#nome_requerente").val("");
                    }
                    else {
                        id_processo = dados.data.id;
                        if (tipo_caso == 'processo_inscricao') {
                            $("#nome_requerente").val(dados.data.getregistoentrada.proveniencia);
                        }
                        else {
                            $("#nome_requerente").val(dados.data.getpessoa.nome);
                        }

                    }

                })
                .catch(error => {
                    console.error('Erro:', error);
                });
        }

    });

    btnAdicionar.addEventListener("click", () => {

        var num_processo = $("#num_processo").val();
        var tipo_caso = $("#tipo_caso").val();
        var observacao = $("#observacao").val();

        if (num_processo == '' || num_processo == null) {
            sweetAlert({
                type: "warning",
                title: "Aviso!",
                text: "Digite o nº do processo / nº da cédula",
                timer: 4000
            });
            id_processo = 0;
        }
        else if (id_processo == 0) {
            sweetAlert({
                type: "warning",
                title: "Aviso!",
                text: "Não foi indicado nenhum processo",
                timer: 4000
            });
            id_processo = 0;
        }
        else if (observacao == '' || observacao == null) {
            sweetAlert({
                type: "warning",
                title: "Aviso!",
                text: "Digite a observação",
                timer: 4000
            });
        }
        else {

            const formData = new FormData();
            formData.append('inscricao_id', id_processo);
            formData.append('observacao', observacao);
            formData.append('tipo_caso', tipo_caso);

            Swal.fire({
                title: "Confirmação",
                text: "Tem certeza que deseja registar este caso especial?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#34c38f",
                cancelButtonColor: "#f46a6a",
                confirmButtonText: "Salvar!",
                cancelButtonText: "Cancelar",
                showLoaderOnConfirm: true,
                preConfirm: function () {
                    return $.ajax({
                        url: "/system/caso-especial/insert",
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
                                    text: 'Dados registados com sucesso!',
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
        }

    });


    btnCancelar.addEventListener("click", () => {

        id_processo = 0;
        $("#nome_requerente").val("");
        $("#observacao").val("");
        $("#num_processo").val("");
        const modalElement = document.getElementById('modal-adicionar-processo');
        const modal = bootstrap.Modal.getInstance(modalElement);
        modal.hide();

    });

});
<?php
include_once("requests.php");
include_once("../../../templates/heads.php");
include_once("../../../templates/Loading.php")
?>
<link rel="stylesheet" href="style.css">

<div class="container-fluid" id="form-container">
    <div class="Corpo auto-height">

        <div class="row">
            <div class="col-12 col-lg-8">
                <h4 class="titulo">Preparação do Inventário</h4>
                <p class="mb-1">
                    Gera um <b>backup em CSV</b> de todas as tags do estoque (tabela <b>tagsreposicao</b>).
                    O arquivo fica <b>salvo no servidor</b> e também é <b>baixado neste computador</b>.
                </p>
                <p class="small mb-0 aviso">
                    Faça antes de qualquer endereço ser aberto no APP de inventário.
                    O código de barras sai como texto, para o Excel não converter em número.
                </p>
            </div>
            <div class="col-12 col-lg-4 d-flex align-items-center justify-content-lg-end mt-3 mt-lg-0">
                <button type="button" id="ButtonPreparar" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-file-csv"></i> Preparar Inventário
                </button>
            </div>
        </div>

        <!-- Resultado da última preparação -->
        <div id="Resultado" class="mt-4 d-none">
            <div class="row text-center">
                <div class="col-12 col-md-3">
                    <label class="form-label">Tags no backup</label>
                    <label class="form-control btn-primary" id="TotalTags"></label>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">Tags em inventário</label>
                    <label class="form-control btn-primary" id="TotalInventario"></label>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">Gerado em</label>
                    <label class="form-control btn-primary" id="DataHora"></label>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">Arquivo</label>
                    <label class="form-control btn-primary text-truncate" id="NomeArquivo"></label>
                </div>
            </div>
            <div class="alert alert-warning mt-3 d-none" id="AvisoIniciados"></div>

            <!-- Etapa 2: aparece só depois que o backup foi gerado -->
            <div class="row mt-3">
                <div class="col-12 col-lg-8">
                    <p class="mb-0">
                        <b>Próximo passo:</b> limpar a tabela <b>tagsreposicao_inventario</b>.
                        Antes de apagar, o sistema guarda uma cópia em
                        <b>"Reposicao".tagsreposicao_AAAAMMDD_HHMMSS_inv</b>.
                    </p>
                </div>
                <div class="col-12 col-lg-4 d-flex align-items-center justify-content-lg-end mt-3 mt-lg-0">
                    <button type="button" id="ButtonLimpar" class="btn btn-danger btn-lg">
                        <i class="fa-solid fa-broom"></i> Limpar tabela e<br>iniciar inventário
                    </button>
                </div>
            </div>
            <div class="alert alert-success mt-3 d-none" id="ResultadoLimpeza"></div>
        </div>

        <!-- Histórico de arquivos no servidor -->
        <h6 class="titulo mt-4">Backups salvos no servidor</h6>
        <div class="table-responsive">
            <table class="table table-bordered" id="TableArquivos">
                <thead>
                    <tr>
                        <th scope="col">Arquivo</th>
                        <th scope="col">Gerado em</th>
                        <th scope="col">Tamanho</th>
                        <th scope="col">Baixar</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Preenchida via JavaScript -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once("../../../templates/footer.php"); ?>
<script src="script.js"></script>

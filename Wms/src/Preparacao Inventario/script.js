// CSV gerado nesta tela; é exigido pela API para liberar a limpeza.
let arquivoPreparado = null;

$(document).ready(() => {
    $('#NomeRotina').text('Preparação do Inventário');
    ListarArquivos();
});

$('#ButtonPreparar').click(() => {
    Swal.fire({
        title: 'Preparar inventário?',
        html: 'Será gerado o backup de todas as tags de <b>tagsreposicao</b>,<br>salvo no servidor e baixado neste computador.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sim, preparar',
        cancelButtonText: 'Cancelar',
    }).then((escolha) => {
        if (escolha.isConfirmed) {
            PrepararInventario();
        }
    });
});

const PrepararInventario = () => {
    $('#loadingModal').modal('show');
    $('#ButtonPreparar').prop('disabled', true);

    $.ajax({
        type: 'POST',
        url: 'requests.php',
        contentType: 'application/json',
        dataType: 'json',
        data: JSON.stringify({ acao: 'Preparar_Inventario' }),
        success: (data) => {
            if (!data || data.status !== true) {
                Swal.fire({ title: 'Erro', text: (data && data.mensagem) || 'Não foi possível gerar o backup.', icon: 'error' });
                return;
            }

            arquivoPreparado = data.arquivo;
            MostrarResultado(data);
            BaixarArquivo(data.arquivo);
            ListarArquivos();

            Swal.fire({
                title: 'Backup gerado!',
                html: `<b>${formatarNumero(data.total_tags)}</b> tags salvas no servidor.<br>O download do arquivo foi iniciado.`,
                icon: 'success',
            });
        },
        error: (jqXHR, textStatus, errorThrown) => {
            console.error('Erro ao preparar o inventário:', textStatus, errorThrown);
            Swal.fire({ title: 'Erro', text: 'Falha na comunicação com o servidor.', icon: 'error' });
        },
        complete: () => {
            $('#loadingModal').modal('hide');
            $('#ButtonPreparar').prop('disabled', false);
        }
    });
};

const MostrarResultado = (data) => {
    $('#TotalTags').text(formatarNumero(data.total_tags));
    $('#TotalInventario').text(formatarNumero(data.total_tags_inventario));
    $('#DataHora').text(data.datahora);
    $('#NomeArquivo').text(data.arquivo).attr('title', data.arquivo);

    const iniciados = data.inventarios_iniciados || [];
    if (iniciados.length > 0) {
        $('#AvisoIniciados')
            .html(`<b>Atenção:</b> há ${iniciados.length} endereço(s) com inventário em andamento: ${iniciados.map(escaparHtml).join(', ')}. ` +
                  'As tags desses endereços estão em tagsreposicao_inventario e não entram neste backup.')
            .removeClass('d-none');
    } else {
        $('#AvisoIniciados').addClass('d-none');
    }
    $('#ResultadoLimpeza').addClass('d-none');
    $('#ButtonLimpar').prop('disabled', false);
    $('#Resultado').removeClass('d-none');
};

$('#ButtonLimpar').click(() => {
    Swal.fire({
        title: 'Limpar tabela de inventário?',
        html: 'Todas as linhas de <b>tagsreposicao_inventario</b> serão apagadas.<br>' +
              'Antes, uma cópia será salva em <b>"Reposicao".tagsreposicao_AAAAMMDD_HHMMSS_inv</b>.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Sim, limpar',
        cancelButtonText: 'Cancelar',
    }).then((escolha) => {
        if (escolha.isConfirmed) {
            LimparInventario(false);
        }
    });
});

const LimparInventario = (forcar) => {
    if (!arquivoPreparado) {
        Swal.fire({ title: 'Atenção', text: 'Faça a preparação do inventário antes.', icon: 'warning' });
        return;
    }
    $('#loadingModal').modal('show');
    $('#ButtonLimpar').prop('disabled', true);

    $.ajax({
        type: 'POST',
        url: 'requests.php',
        contentType: 'application/json',
        dataType: 'json',
        data: JSON.stringify({ acao: 'Limpar_Inventario', arquivo: arquivoPreparado, forcar: forcar }),
        success: (data) => {
            // Há endereços com inventário em andamento: pede uma segunda confirmação.
            if (data && data.precisa_confirmar) {
                $('#ButtonLimpar').prop('disabled', false);
                Swal.fire({
                    title: 'Inventário em andamento',
                    html: `${data.inventarios_iniciados.length} endereço(s) ainda estão abertos no APP:<br>` +
                          `<b>${data.inventarios_iniciados.map(escaparHtml).join(', ')}</b><br><br>` +
                          'As tags desses endereços estão só na tabela de inventário. ' +
                          'Elas irão para a tabela de backup e sairão do inventário. Continuar mesmo assim?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Continuar',
                    cancelButtonText: 'Cancelar',
                }).then((escolha) => {
                    if (escolha.isConfirmed) {
                        LimparInventario(true);
                    }
                });
                return;
            }

            if (!data || data.status !== true) {
                $('#ButtonLimpar').prop('disabled', false);
                Swal.fire({ title: 'Erro', text: (data && data.mensagem) || 'Não foi possível limpar o inventário.', icon: 'error' });
                return;
            }

            $('#TotalInventario').text('0');
            $('#ResultadoLimpeza')
                .html(`<b>Pronto para o inventário!</b> ${formatarNumero(data.linhas_apagadas)} tags removidas de tagsreposicao_inventario. ` +
                      `Backup de segurança: <b>${escaparHtml(data.tabela_backup)}</b> (${formatarNumero(data.linhas_backup)} linhas). ` +
                      'Agora os operadores já podem abrir os endereços na tela Inventário do APP.')
                .removeClass('d-none');

            Swal.fire({
                title: 'Inventário liberado!',
                html: `Backup salvo em <b>${escaparHtml(data.tabela_backup)}</b>.<br>Os operadores já podem iniciar no APP.`,
                icon: 'success',
            });
        },
        error: (jqXHR, textStatus, errorThrown) => {
            console.error('Erro ao limpar o inventário:', textStatus, errorThrown);
            $('#ButtonLimpar').prop('disabled', false);
            Swal.fire({ title: 'Erro', text: 'Falha na comunicação com o servidor.', icon: 'error' });
        },
        complete: () => {
            $('#loadingModal').modal('hide');
        }
    });
};

// Download no PC do usuário (o requests.php busca o arquivo no servidor).
const BaixarArquivo = (arquivo) => {
    const link = document.createElement('a');
    link.href = `requests.php?acao=Baixar_Csv&arquivo=${encodeURIComponent(arquivo)}`;
    link.download = arquivo;
    document.body.appendChild(link);
    link.click();
    link.remove();
};

const ListarArquivos = () => {
    $.ajax({
        type: 'GET',
        url: 'requests.php',
        dataType: 'json',
        data: { acao: 'Listar_Arquivos' },
        success: (lista) => {
            const corpo = $('#TableArquivos tbody').empty();
            if (!lista || lista.length === 0) {
                corpo.append('<tr><td colspan="4" class="text-center text-muted">Nenhum backup gerado ainda.</td></tr>');
                return;
            }
            lista.forEach((item) => {
                corpo.append(`
                    <tr>
                        <td>${escaparHtml(item.arquivo)}</td>
                        <td class="text-center">${escaparHtml(item.datahora)}</td>
                        <td class="text-end">${formatarTamanho(item.tamanho_bytes)}</td>
                        <td class="text-center acoes">
                            <i class="fa-solid fa-download" title="Baixar" onclick="BaixarArquivo('${escaparHtml(item.arquivo)}')"></i>
                        </td>
                    </tr>`);
            });
        },
        error: (jqXHR, textStatus) => console.error('Erro ao listar os backups:', textStatus),
    });
};

const formatarNumero = (n) => Number(n || 0).toLocaleString('pt-BR');

const formatarTamanho = (bytes) => {
    if (bytes >= 1048576) return (bytes / 1048576).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' MB';
    return (bytes / 1024).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' KB';
};

const escaparHtml = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

// Volta para a tela de onde o usuário veio; se abriu direto, cai na Fila de Fases
document.getElementById('btn-voltar').addEventListener('click', () => {
    if (document.referrer && window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = '../FilaDeFases';
    }
});

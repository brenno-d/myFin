<?php if (!defined('APP_STARTED')) { http_response_code(404); exit; } ?>
<div class="modal fade" id="modalMovimento" tabindex="-1" aria-labelledby="tituloMovimento" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lancamento"><div class="modal-content"><form id="formMovimento">
        <div class="modal-header"><h2 class="modal-title" id="tituloMovimento">Novo lançamento</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
        <div class="modal-body"><div class="alert alert-danger d-none erro-formulario" role="alert"></div>
            <div class="row g-3">
                <div class="col-sm-4"><label class="form-label" for="tipoMovimento">Tipo <span class="obrigatorio">*</span></label><select class="form-select" id="tipoMovimento" name="acao" required><option value="entrada">Entrada</option><option value="saida">Saída</option><option value="transferencia">Transferência</option></select></div><div class="col-sm-8"></div>
                <div class="col-sm-5"><label class="form-label" for="valorMovimento">Valor <span class="obrigatorio">*</span></label><div class="input-group"><span class="input-group-text">R$</span><input class="form-control" id="valorMovimento" name="valor" inputmode="decimal" data-dinheiro pattern="(?:[0-9]{1,6}|[0-9]{1,3}\.[0-9]{3})(?:,[0-9]{1,2})?" placeholder="0,00" required></div></div>
                <div class="col-sm-4"><label class="form-label" for="dataMovimento">Data <span class="obrigatorio">*</span></label><input class="form-control" id="dataMovimento" name="data" type="date" min="2000-01-01" max="2100-12-31" required></div>
                <div class="col-sm-3"><label class="form-label" for="frequenciaMovimento">Frequência <span class="obrigatorio">*</span></label><select class="form-select" id="frequenciaMovimento" name="frequencia"><option value="unica">Única</option><option value="fixa">Fixa mensal</option><option value="parcelada">Parcelada</option></select></div>
                <div class="col-sm-5" id="campoDescricao"><label class="form-label" for="descricaoMovimento">Descrição <span class="obrigatorio">*</span></label><input class="form-control" id="descricaoMovimento" name="descricao" maxlength="60" placeholder="Ex.: Salário do mês" required></div>
                <div class="col-sm-7" id="campoConta"><label class="form-label" for="contaMovimento">Conta <span class="obrigatorio">*</span></label><select class="form-select" id="contaMovimento" name="id_conta_usuario" required></select></div>
                <div id="camposTransferencia" class="col-12" hidden><div class="row g-3"><div class="col-sm-6"><label class="form-label" for="origemMovimento">Conta de origem <span class="obrigatorio">*</span></label><select class="form-select" id="origemMovimento" name="id_conta_origem" required disabled></select></div><div class="col-sm-6"><label class="form-label" for="destinoMovimento">Conta de destino <span class="obrigatorio">*</span></label><select class="form-select" id="destinoMovimento" name="id_conta_destino" required disabled></select></div></div></div>
                <div class="col-sm-7" id="campoCategoria"><label class="form-label" for="categoriaMovimento">Categoria <span class="obrigatorio">*</span></label><select class="form-select" id="categoriaMovimento" name="id_categoria" required></select></div>
                <div class="col-sm-5" id="campoParcelas" hidden><label class="form-label" for="parcelasMovimento">Número de parcelas <span class="obrigatorio">*</span></label><input class="form-control" id="parcelasMovimento" name="parcelas" type="number" min="2" max="60" value="2" required disabled></div>
                <div id="camposSaida" class="col-12" hidden><div class="row g-3"><div class="col-sm-5"><label class="form-label" for="formaMovimento">Método de pagamento <span class="obrigatorio">*</span></label><select class="form-select" id="formaMovimento" name="id_forma_pagamento" required disabled></select></div><div class="col-sm-4"><label class="form-label" for="vencimentoMovimento">Vencimento <span class="obrigatorio">*</span></label><input class="form-control" id="vencimentoMovimento" name="vencimento" type="date" min="2000-01-01" max="2100-12-31" required disabled></div><div class="col-sm-3 d-flex align-items-end pb-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="pago" id="pagoMovimento" disabled><label class="form-check-label" for="pagoMovimento">Já foi paga</label></div></div></div><div id="campoCartaoMovimento" class="mt-3" hidden><label class="form-label" for="cartaoMovimento">Cartão vinculado <span class="opcional">(opcional)</span></label><select class="form-select" id="cartaoMovimento" name="id_cartao" disabled></select></div></div>
                <div class="col-12" id="campoMetaMovimento" hidden>
                    <label class="form-label" for="metaMovimento">Meta de gastos <span class="opcional">(opcional)</span></label>
                    <select class="form-select" id="metaMovimento" name="id_meta_gasto" aria-describedby="ajudaMetaMovimento" disabled>
                        <option value="">Sem meta</option>
                    </select>
                    <p class="form-text mb-0" id="ajudaMetaMovimento"></p>
                </div>
            </div><p class="form-text mt-3 mb-0" id="ajudaMovimento">Receitas com data futura entram no saldo projetado.</p><button class="botao-texto mt-2" type="button" id="cadastrarContaMovimento">Cadastrar uma conta</button>
        </div><div class="modal-footer"><button type="submit" class="btn btn-verde">Confirmar</button><button type="button" class="btn btn-coral" data-bs-dismiss="modal">Cancelar</button></div>
    </form></div></div>
</div>
<div class="modal fade" id="modalMeta" tabindex="-1" aria-labelledby="tituloMeta" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="formMeta">
    <div class="modal-header"><h2 class="modal-title" id="tituloMeta">Nova meta de gastos</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body"><div class="alert alert-danger d-none erro-formulario" role="alert"></div><div id="avisoMetas" class="alert alert-warning d-none">As metas ainda não estão disponíveis neste banco.</div><input type="hidden" name="acao" value="meta"><div class="mb-3"><label class="form-label" for="nomeMeta">Nome <span class="obrigatorio">*</span></label><input class="form-control" id="nomeMeta" name="nome" maxlength="60" placeholder="Ex.: Livros" required></div><div class="mb-3"><label class="form-label" for="categoriaMeta">Categoria <span class="obrigatorio">*</span></label><select class="form-select" id="categoriaMeta" name="id_categoria_saida" required></select></div><div class="row g-3"><div class="col-sm-6"><label class="form-label" for="valorMeta">Limite (R$) <span class="obrigatorio">*</span></label><input class="form-control" id="valorMeta" name="valor" inputmode="decimal" data-dinheiro pattern="(?:[0-9]{1,6}|[0-9]{1,3}\.[0-9]{3})(?:,[0-9]{1,2})?" placeholder="0,00" required></div><div class="col-sm-6"><label class="form-label" for="mesMeta">Mês <span class="obrigatorio">*</span></label><input class="form-control" id="mesMeta" name="mes" type="month" min="2000-01" max="2100-12" required></div></div><p class="form-text mt-3 mb-0">O progresso soma as despesas pagas que você vincular a esta meta.</p></div>
    <div class="modal-footer"><button type="submit" class="btn btn-verde">Confirmar</button><button type="button" class="btn btn-coral" data-bs-dismiss="modal">Cancelar</button></div>
</form></div></div></div>
<div class="modal fade" id="modalContas" tabindex="-1" aria-labelledby="tituloNovaConta" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="formConta">
    <div class="modal-header"><h2 class="modal-title" id="tituloNovaConta">Adicionar conta</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body">
        <div class="alert alert-danger d-none erro-formulario" role="alert"></div>
        <input type="hidden" name="acao" value="conta">
        <input type="hidden" name="id" id="idConta">
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="nomeConta">Nome da conta <span class="obrigatorio">*</span></label><input class="form-control" id="nomeConta" name="nome" maxlength="45" placeholder="Ex.: Conta do dia a dia" required></div>
            <div class="col-12">
                <label class="form-label" id="rotuloBancoConta" for="bancoConta">Banco <span class="obrigatorio">*</span></label>
                <select class="form-select" id="bancoConta" name="banco" aria-describedby="avisoBancoConta" required disabled>
                    <option value="">Selecione um banco</option>
                    <option value="sem-banco">Sem banco</option>
                    <?php
                    $logos = require __DIR__ . '/../../../config/logos_bancos.php';
                    $duplicados = require __DIR__ . '/../../../config/bancos_duplicados.php';
                    $pastaLogos = __DIR__ . '/../../../public/assets/img/bancos/';
                    foreach (require __DIR__ . '/../../../config/bancos.php' as $ispb => $instituicao):
                        $logo = $logos[$ispb] ?? null;
                        $temLogo = $logo !== null && is_file($pastaLogos . $logo);
                        $visivel = $temLogo && !isset($duplicados[$ispb]);
                    ?>
                        <option value="<?= htmlspecialchars((string) $ispb, ENT_QUOTES, 'UTF-8') ?>"<?= $visivel ? '' : ' hidden' ?><?php if ($temLogo): ?> data-logo="assets/img/bancos/<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>><?= htmlspecialchars($instituicao, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="dropdown" id="seletorBanco" hidden>
                    <button class="form-select banco-controle" type="button" id="botaoBanco" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                        aria-haspopup="listbox" aria-expanded="false" aria-controls="opcoesBanco"
                        aria-labelledby="rotuloBancoConta bancoAtual" aria-describedby="avisoBancoConta erroBancoConta" disabled>
                        <span id="bancoAtual">Selecione um banco</span>
                    </button>
                    <div class="dropdown-menu banco-menu">
                        <input class="form-control" type="search" id="buscaBanco" placeholder="Buscar banco ou código" aria-label="Buscar banco ou código" autocomplete="off">
                        <div class="banco-opcoes" id="opcoesBanco" role="listbox" aria-labelledby="rotuloBancoConta"></div>
                        <p class="form-text px-2 mb-1" id="bancosSemResultado" role="status" hidden>Nenhum banco encontrado.</p>
                    </div>
                </div>
                <p id="avisoBancoConta" class="form-text mb-0" hidden>Aplique a migração de frequências e bancos no Supabase para selecionar um banco.</p>
                <p id="erroBancoConta" class="form-text text-danger mb-0" role="alert" hidden>Selecione um banco.</p>
            </div>
            <div class="col-sm-6"><label class="form-label" for="tipoConta">Tipo <span class="obrigatorio">*</span></label><select class="form-select" id="tipoConta" name="id_tipo_conta" required></select></div>
            <div class="col-sm-6"><label class="form-label" for="saldoConta">Saldo atual (R$) <span class="obrigatorio">*</span></label><input class="form-control" id="saldoConta" name="saldo" inputmode="decimal" data-dinheiro="saldo" pattern="-?(?:[0-9]{1,9}|[0-9]{1,3}(?:\.[0-9]{3}){1,2})(?:,[0-9]{1,2})?" value="0,00" required></div>
        </div>
        <div id="camposBancarios" class="mt-3" hidden>
            <div class="mb-3"><label class="form-label" for="titularConta">Titular</label><input class="form-control" id="titularConta" name="titular" maxlength="120" autocomplete="name"></div>
            <div class="row g-3"><div class="col-sm-6"><label class="form-label" for="agenciaConta">Agência</label><input class="form-control" id="agenciaConta" name="agencia" maxlength="15" placeholder="0000"></div><div class="col-sm-6"><label class="form-label" for="numeroConta">Número da conta</label><input class="form-control" id="numeroConta" name="numero" maxlength="30" placeholder="12345678-9"></div></div>
        </div>
        <p id="avisoBancario" class="form-text mt-3 mb-0"></p>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-verde">Confirmar</button><button type="button" class="btn btn-coral" data-bs-dismiss="modal">Cancelar</button></div>
</form></div></div>
<div class="modal fade" id="modalPix" tabindex="-1" aria-labelledby="tituloPix" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="formPix">
    <div class="modal-header"><h2 class="modal-title" id="tituloPix">Adicionar chave Pix</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div><div class="modal-body"><div class="alert alert-danger d-none erro-formulario" role="alert"></div><p class="aviso-extensao form-text" hidden>O cadastro de chaves Pix precisa ser habilitado no banco de dados.</p><input type="hidden" name="acao" value="pix"><input type="hidden" name="id_conta_usuario" id="contaPix"><div class="mb-3"><label class="form-label" for="tipoPix">Tipo da chave <span class="obrigatorio">*</span></label><select class="form-select" id="tipoPix" name="tipo" required><option value="email">Email</option><option value="telefone">Telefone</option><option value="cpf">CPF</option><option value="cnpj">CNPJ</option><option value="aleatoria">Aleatória</option></select></div><label class="form-label" for="chavePix">Chave <span class="obrigatorio">*</span></label><input class="form-control" id="chavePix" name="chave" maxlength="180" required><p class="form-text mt-3 mb-0">Cadastre uma chave que já pertence a esta conta.</p></div><div class="modal-footer"><button type="submit" class="btn btn-verde">Confirmar</button><button type="button" class="btn btn-coral" data-bs-dismiss="modal">Cancelar</button></div>
</form></div></div></div>
<div class="modal fade" id="modalCartao" tabindex="-1" aria-labelledby="tituloCartao" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="formCartao">
    <div class="modal-header"><h2 class="modal-title" id="tituloCartao">Adicionar cartão</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div><div class="modal-body"><div class="alert alert-danger d-none erro-formulario" role="alert"></div><p class="aviso-extensao form-text" hidden>O cadastro de cartões precisa ser habilitado no banco de dados.</p><input type="hidden" name="acao" value="cartao"><input type="hidden" name="id_conta_usuario" id="contaCartao"><div class="mb-3"><label class="form-label" for="nomeCartao">Nome do cartão <span class="obrigatorio">*</span></label><input class="form-control" id="nomeCartao" name="nome" maxlength="60" placeholder="Ex.: Meu cartão principal" required></div><div class="row g-3"><div class="col-sm-6"><label class="form-label" for="tipoCartao">Tipo <span class="obrigatorio">*</span></label><select class="form-select" id="tipoCartao" name="tipo" required><option value="debito">Débito</option><option value="credito">Crédito</option><option value="multiplo">Múltiplo</option></select></div><div class="col-sm-6"><label class="form-label" for="finalCartao">Últimos 4 dígitos <span class="obrigatorio">*</span></label><input class="form-control" id="finalCartao" name="final" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" placeholder="0000" required></div><div class="col-sm-6"><label class="form-label" for="validadeCartao">Validade</label><input class="form-control" id="validadeCartao" name="validade" type="month" min="2000-01" max="2100-12"></div><div class="col-sm-6" id="campoDiaCartao" hidden><label class="form-label" for="diaCartao">Dia de vencimento</label><input class="form-control" id="diaCartao" name="dia" type="number" min="1" max="31" disabled></div></div><p class="form-text mt-3 mb-0">Informe somente os últimos quatro dígitos para identificar o cartão.</p></div><div class="modal-footer"><button type="submit" class="btn btn-verde">Confirmar</button><button type="button" class="btn btn-coral" data-bs-dismiss="modal">Cancelar</button></div>
</form></div></div></div>
<div class="modal fade" id="modalFiltro" tabindex="-1" aria-labelledby="tituloFiltro" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="formFiltro">
    <div class="modal-header"><h2 class="modal-title" id="tituloFiltro">Filtrar extrato</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div><div class="modal-body"><div class="row g-3"><div class="col-sm-6"><label class="form-label" for="filtroTipo">Tipo</label><select class="form-select" name="tipo" id="filtroTipo"><option value="">Todos</option><option value="entrada">Entradas</option><option value="saida">Saídas</option><option value="transferencia">Transferências</option></select></div><div class="col-sm-6"><label class="form-label" for="filtroStatus">Status</label><select class="form-select" name="status" id="filtroStatus"><option value="">Todos</option><option value="efetivado">Efetivado</option><option value="pendente">Pendente</option></select></div><div class="col-12"><label class="form-label" for="filtroConta">Conta</label><select class="form-select" id="filtroConta" name="conta"></select></div><div class="col-12"><label class="form-label" for="filtroCategoria">Categoria</label><select class="form-select" id="filtroCategoria" name="categoria"></select></div><div class="col-12"><label class="form-label" for="filtroCartao">Cartão</label><select class="form-select" id="filtroCartao" name="cartao"></select></div></div></div><div class="modal-footer"><button type="submit" class="btn btn-verde">Aplicar filtros</button><button type="button" class="btn btn-coral" data-bs-dismiss="modal">Cancelar</button></div>
</form></div></div></div>
<div class="modal fade" id="modalPerfil" tabindex="-1" aria-labelledby="tituloPerfil" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="tituloPerfil">Seu perfil</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="perfil-resumo">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <div>
                        <strong><?= $nome ?></strong>
                        <p class="texto-suave mb-0"><?= $email !== '' ? $email : 'E-mail indisponível' ?></p>
                    </div>
                </div>
            </div>
            <form class="modal-footer" action="index.php?rota=desconectar" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-coral">Desconectar</button>
                <button type="button" class="btn btn-verde" data-bs-dismiss="modal">Fechar</button>
            </form>
        </div>
    </div>
</div>

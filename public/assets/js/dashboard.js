(() => {
  "use strict";
  const $ = (id) => document.getElementById(id);
  const todos = (s) => [...document.querySelectorAll(s)];
  const moeda = new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  });
  const reais = (v) => moeda.format(v / 100);
  const centavos = (v) => Math.round(Number(v || 0) * 100);
  const soma = (a, campo) => a.reduce((t, e) => t + centavos(e[campo]), 0);
  const moedaCampo = new Intl.NumberFormat("pt-BR", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
  const agrupado = /^-?\d{1,3}(?:\.\d{3})+$/;
  const dinheiroParaApi = (v) =>
    v.includes(",") || agrupado.test(v) ? v.replace(/\./g, "").replace(",", ".") : v;
  const campoBanco = $("bancoConta");
  const instituicoes = new Map(
    [...campoBanco.options].filter((o) => o.value).map((o) => [
      o.value, { nome: o.textContent, logo: o.dataset.logo, visivel: !o.hidden },
    ]),
  );
  const sim = (v) => v === true || v === 1 || v === "1" || v === "true";
  const esc = (v) =>
    String(v ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  const dia = (v) => {
    if (!v) return "";
    if (String(v).length === 10) return v;
    const p = new Intl.DateTimeFormat("en-CA", {
      timeZone: "America/Sao_Paulo",
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
    }).formatToParts(new Date(v));
    return ["year", "month", "day"]
      .map((k) => p.find((e) => e.type === k)?.value)
      .join("-");
  };
  const dataBR = (v) => dia(v).split("-").reverse().join("/");
  const mesNome = (mes) =>
    new Date(`${mes}-01T12:00:00`).toLocaleDateString("pt-BR", {
      month: "long",
      year: "numeric",
    });
  const contaPorId = (id) =>
    dados?.contas.find((c) => Number(c.cd_conta_usuario) === Number(id));
  const nomeConta = (id) => contaPorId(id)?.nm_conta_usuario || "Conta indisponível";
  const categoria = (tipo, id) =>
    tipo === "entrada"
      ? dados.categorias_entrada.find(
          (c) => Number(c.cd_categoria_entrada) === Number(id),
        )?.nm_categoria_entrada
      : dados.categorias_saida.find(
          (c) => Number(c.cd_categoria_saida) === Number(id),
        )?.ds_categoria_saida;
  const forma = (id) =>
    dados.formas_pagamento.find(
      (f) => Number(f.cd_forma_pagamento) === Number(id),
    )?.nm_forma_pagamento || "Não informado";
  const titulos = {
    "visao-geral": [
      "Visão geral",
      "Suas contas, metas e movimentações do mês.",
    ],
    extrato: ["Extrato", "Cada entrada e saída, em um só lugar."],
    contas: ["Contas", "Organize as contas que fazem parte do seu dia a dia."],
    conta: ["Detalhes da conta", "Informações, cartões e movimentações."],
    dashboard: ["Dashboard", "Visualize suas estatísticas e gastos."],
  };
  let dados = null,
    pagina = document.body.dataset.pagina,
    contaId = new URLSearchParams(location.search).get("id");
  let projetado = false,
    periodo = "90",
    filtros = {},
    salvando = false,
    requisicao,
    voltarMovimento = false;

  const relatorios = criarRelatorios({
    $, reais, centavos, sim, esc, dia, dataBR, mesNome,
    categoria, forma, nomeConta, contaEmLinha, vazio,
  });
  const atualizarExtrato = () => relatorios.renderizarExtrato(dados, filtros, periodo);
  const atualizarEstatisticas = () => relatorios.renderizarEstatisticas(dados);

  async function api(opcoes = {}) {
    const r = await fetch(
      `index.php?rota=api/dashboard&mes=${encodeURIComponent($("mesReferencia").value)}`,
      {
        credentials: "same-origin",
        ...opcoes,
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')
            .content,
        },
      },
    );
    if (r.status === 401) {
      location.assign("index.php?rota=login");
      throw new Error("Sua sessão expirou. Entre novamente.");
    }
    let resultado;
    try {
      resultado = await r.json();
    } catch {
      throw new Error(
        "O servidor não retornou uma resposta válida. Tente novamente.",
      );
    }
    if (!r.ok)
      throw new Error(
        resultado.erro || "Não foi possível concluir a operação.",
      );
    return resultado;
  }
  function aviso(t) {
    $("textoAviso").textContent = t;
    $("aviso").classList.remove("d-none");
  }
  function sucesso(t) {
    $("textoSucesso").textContent = t;
    bootstrap.Toast.getOrCreateInstance($("toastSucesso")).show();
  }
  function vazio(titulo, descricao, atributos = "", texto = "") {
    return `<div class="vazio"><i class="bi bi-journal" aria-hidden="true"></i><h3>${esc(titulo)}</h3><p>${esc(descricao)}</p>${texto ? `<button type="button" class="botao-texto" ${atributos}>${esc(texto)}</button>` : ""}</div>`;
  }
  function mostrarPagina(nova, id = null, historico = true) {
    if (!titulos[nova]) nova = "visao-geral";
    pagina = nova;
    contaId = id;
    document.body.dataset.pagina = nova;
    todos("section[data-pagina]").forEach((s) => {
      s.hidden = s.dataset.pagina !== nova;
    });
    todos(".nav-link[data-rota]").forEach((a) => {
      const ativo = a.dataset.rota === (nova === "conta" ? "contas" : nova);
      a.classList.toggle("active", ativo);
      if (ativo) a.setAttribute("aria-current", "page");
      else a.removeAttribute("aria-current");
    });
    $("tituloPagina").textContent = titulos[nova][0];
    $("subtituloPagina").textContent = titulos[nova][1];
    document.title = `${titulos[nova][0]} | Finanças`;
    if (historico) {
      const url = new URL(location.href);
      url.searchParams.set("rota", nova);
      if (id) url.searchParams.set("id", id);
      else url.searchParams.delete("id");
      history.pushState(null, "", url);
      $("conteudo").focus({ preventScroll: true });
      window.scrollTo({ top: 0 });
    }
    bootstrap.Collapse.getInstance($("menuPrincipal"))?.hide();
    if (dados && nova === "conta") renderizarDetalhes();
  }
  async function carregar() {
    if (!$("mesReferencia").checkValidity() || !$("mesReferencia").value)
      return;
    requisicao?.abort();
    const atual = new AbortController();
    requisicao = atual;
    $("painel").setAttribute("aria-busy", "true");
    $("carregamento").classList.remove("d-none");
    $("aviso").classList.add("d-none");
    try {
      const resultado = await api({ signal: atual.signal });
      if (atual.signal.aborted) return;
      dados = resultado;
      renderizar();
    } catch (e) {
      if (e.name === "AbortError") return;
      dados = null;
      aviso(e.message);
      for (const id of [
        "listaContas",
        "listaMetas",
        "listaExtrato",
        "detalhesConta",
        "chavesPix",
        "cartoesConta",
        "extratoConta",
        "legendaCategorias",
        "listaFixos",
        "graficoHistorico",
      ])
        $(id).innerHTML =
          '<p class="aviso-inline">Dados indisponíveis. Tente novamente.</p>';
      for (const id of [
        "totalContas",
        "saldoMes",
        "valorReceita",
        "valorDespesa",
        "patrimonioTotal",
        "totalFixos",
        "totalHistorico",
        "categoriasTotal",
      ])
        $(id).textContent = "—";
      $("tabelaContas").replaceChildren();
      $("resumoExtrato").replaceChildren();
      $("quantidadeContas").textContent = "";
      $("numeroContas").textContent = "";
      $("quantidadeLancamentos").textContent = "";
      $("quantidadeFixos").textContent = "Dados indisponíveis";
      $("graficoCategorias").style.background = "#eef0ec";
      $("barraReceita").style.height = "0";
      $("barraDespesa").style.height = "0";
      $("grafico").setAttribute("aria-label", "Dados indisponíveis");
    } finally {
      if (requisicao === atual) {
        $("carregamento").classList.add("d-none");
        $("painel").setAttribute("aria-busy", "false");
      }
    }
  }
  function renderizarContasPagar() {
    const itens = [...dados.pendentes, ...dados.pendencias_fixas];
    itens.sort((a, b) =>
      (a.dt_vencimento || a.dt_saida).localeCompare(b.dt_vencimento || b.dt_saida),
    );
    $("listaContas").innerHTML = itens.length
      ? itens
          .map((c) => {
            const venc = dia(c.dt_vencimento || c.dt_saida);
            const mes = new Date(`${venc}T12:00:00`)
              .toLocaleDateString("pt-BR", { month: "short" })
              .replace(".", "");
            const indisponivel = c.fixa && !dados.extensao_disponivel;
            return `<div class="conta-linha"><div class="data-conta" title="${esc(dataBR(venc))}"><strong>${esc(venc.slice(8))}</strong><span>${esc(mes)}</span></div><div class="conta-descricao"><h3>${esc(c.ds_motivo_saida)}</h3><p class="${venc < dados.hoje ? "atrasada" : ""}">${venc < dados.hoje ? "Em atraso" : "Em aberto"} · ${contaEmLinha(c.id_conta_usuario)}${c.fixa ? " · Fixa" : ""}</p></div><strong class="conta-valor">− ${reais(centavos(c.vl_saida))}</strong><button class="btn-icone" type="button" data-pagar="${esc(c.cd_saida)}" ${indisponivel ? "disabled" : ""} aria-label="Marcar ${esc(c.ds_motivo_saida)} como paga" title="${indisponivel ? "O pagamento de recorrências precisa ser habilitado." : "Marcar como paga"}"><i class="bi bi-check2-circle" aria-hidden="true"></i></button></div>`;
          })
          .join("")
      : vazio(
          "Nenhuma conta em aberto",
          "Cadastre suas próximas despesas para acompanhar os vencimentos.",
          'data-novo="saida"',
          "Adicionar conta a pagar",
        );
    $("quantidadeContas").textContent = itens.length;
    $("totalContas").textContent = reais(soma(itens, "vl_saida"));
  }
  function renderizarMetas() {
    $("avisoMetas").classList.toggle("d-none", dados.metas_disponiveis);
    $("formMeta").querySelector('[type="submit"]').disabled =
      !dados.metas_disponiveis;
    $("listaMetas").innerHTML = !dados.metas_disponiveis
      ? vazio(
          "Metas indisponíveis",
          "O cadastro de metas ainda precisa ser habilitado.",
        )
      : dados.metas.length
        ? dados.metas
            .map((m) => {
              const gasto = m.gasto_centavos;
              const limite = centavos(m.vl_limite_meta),
                perc = limite ? Math.round((gasto / limite) * 100) : 0;
              return `<div class="meta-item ${gasto > limite ? "meta-excedida" : ""}"><div class="meta-topo"><h3>${esc(m.nm_meta_gasto)}</h3><span>${perc}% utilizado</span></div><div class="progress" role="progressbar" aria-label="${esc(m.nm_meta_gasto)}" aria-valuenow="${Math.min(100, perc)}" aria-valuemin="0" aria-valuemax="100" aria-valuetext="${perc}% do limite utilizado"><div class="progress-bar" style="width:${Math.min(100, perc)}%"></div></div><div class="meta-valores"><div><span>Meta</span><strong>${reais(limite)}</strong></div><div><span>Gasto</span><strong>${reais(gasto)}</strong></div><div><span>${gasto > limite ? "Excedido" : "Restam"}</span><strong>${reais(Math.abs(limite - gasto))}</strong></div></div></div>`;
            })
            .join("")
        : vazio(
            "Suas metas de gastos",
            "Defina um limite para uma categoria neste mês.",
            'data-bs-toggle="modal" data-bs-target="#modalMeta"',
            "Adicionar meta",
          );
  }
  function renderizarResumo() {
    if (!dados) return;
    const modo = projetado ? "projetado" : "realizado";
    const { entrada, saida } = dados.resumo[modo];
    const max = Math.max(entrada, saida, 1);
    $("saldoMes").textContent = reais(entrada - saida);
    $("saldoMes").classList.toggle("negativo", saida > entrada);
    $("valorReceita").textContent = reais(entrada);
    $("valorDespesa").textContent = reais(saida);
    $("barraReceita").style.height = `${(entrada / max) * 100}%`;
    $("barraDespesa").style.height = `${(saida / max) * 100}%`;
    $("grafico").setAttribute(
      "aria-label",
      `Receitas: ${reais(entrada)}. Despesas: ${reais(saida)}.`,
    );
    $("graficoVazio").classList.toggle("d-none", Boolean(entrada || saida));
    $("rotuloSaldo").textContent = projetado
      ? "Saldo projetado do mês"
      : "Saldo realizado do mês";
    $("periodoResumo").textContent = mesNome(dados.mes);
    $("descricaoResumo").textContent = projetado
      ? "Inclui lançamentos futuros e recorrências previstas no mês."
      : "Receitas e despesas efetivadas, por mês de lançamento.";
    $("alternarProjecao").innerHTML =
      `${projetado ? "Ver realizado" : "Ver projetado"} <i class="bi bi-arrow-repeat" aria-hidden="true"></i>`;
    $("alternarProjecao").setAttribute("aria-pressed", String(projetado));
  }
  function iconeBanco(nome, logo, tamanho = "") {
    const iniciais = nome.trim().slice(0, 2).toUpperCase();
    return `<span class="banco-marca ${tamanho}" aria-hidden="true"><span>${esc(iniciais)}</span>${logo ? `<img src="${esc(logo)}" alt="" loading="lazy" decoding="async">` : ""}</span>`;
  }
  function marca(conta, tamanho) {
    const banco = instituicoes.get(conta.cd_ispb_banco);
    return iconeBanco(banco?.nome || conta.nm_conta_usuario, banco?.logo, tamanho);
  }
  function contaEmLinha(id, prefixo = "") {
    const conta = contaPorId(id);
    const nome = esc(prefixo + (conta?.nm_conta_usuario || "Conta indisponível"));
    return instituicoes.has(conta?.cd_ispb_banco)
      ? `<span class="banco-em-linha">${marca(conta, "miniatura")}<span>${nome}</span></span>`
      : nome;
  }
  function detalhes(id) {
    return (
      dados.detalhes_contas.find(
        (d) => Number(d.id_conta_usuario) === Number(id),
      ) || {}
    );
  }
  function renderizarListaContas() {
    const contas = dados.contas_web;
    $("patrimonioTotal").textContent = reais(contas.patrimonio);
    $("numeroContas").textContent = contas.quantidade;
    $("contasVazias").hidden = contas.quantidade > 0;
    $("tabelaContas").closest(".tabela-container").hidden = contas.quantidade === 0;
    $("tabelaContas").innerHTML = contas.linhas;
  }
  function renderizarDetalhes() {
    const conta = contaPorId(contaId);
    if (!conta) {
      $("detalhesConta").innerHTML = vazio(
        "Conta não encontrada",
        "Escolha uma conta na lista de contas financeiras.",
      );
      for (const id of ["chavesPix", "cartoesConta", "extratoConta"])
        $(id).replaceChildren();
      return;
    }
    const detalhes = dados.contas_web.detalhes[Number(contaId)];
    $("tituloPagina").textContent = conta.nm_conta_usuario;
    $("detalhesConta").innerHTML = detalhes.ficha;
    $("chavesPix").innerHTML = detalhes.pix;
    $("cartoesConta").innerHTML = detalhes.cartoes;
    relatorios.renderizarExtratoDaConta(dados, contaId);
  }
  function opcoes(id, itens, chave, texto, vazio = "Selecione") {
    const s = $(id),
      anterior = s.value;
    s.replaceChildren(new Option(vazio, ""));
    for (const i of itens) s.add(new Option(i[texto], i[chave]));
    if ([...s.options].some((o) => o.value === anterior)) s.value = anterior;
  }
  function atualizarSeletorBanco() {
    const botao = $("botaoBanco");
    const banco = instituicoes.get(campoBanco.value);
    botao.disabled = campoBanco.disabled;
    botao.removeAttribute("aria-invalid");
    $("erroBancoConta").hidden = true;
    $("bancoAtual").innerHTML = banco
      ? iconeBanco(banco.nome, banco.logo, "pequena") + esc(banco.nome)
      : "Selecione um banco";
  }
  function ativarSeletorBanco() {
    if (!window.bootstrap?.Dropdown) return;

    const seletor = $("seletorBanco");
    const botao = $("botaoBanco");
    const busca = $("buscaBanco");
    const lista = $("opcoesBanco");
    const menu = bootstrap.Dropdown.getOrCreateInstance(botao);
    const normalizar = (texto) => texto.toLowerCase().normalize("NFD").replace(/\p{Diacritic}/gu, "");
    const catalogo = [...instituicoes]
      .filter(([, banco]) => banco.visivel)
      .map(([ispb, banco]) => ({
        ispb, ...banco, busca: normalizar(`${banco.nome} ${ispb}`),
      }));
    const listar = () => {
      const termo = normalizar(busca.value.trim());
      const bancos = catalogo.filter((banco) => banco.busca.includes(termo));
      lista.innerHTML = bancos.map(({ ispb, nome, logo }) =>
        `<button class="dropdown-item banco-opcao" type="button" role="option" tabindex="-1" data-ispb="${esc(ispb)}" aria-selected="${ispb === campoBanco.value}">${iconeBanco(nome, logo, "pequena")}<span>${esc(nome)}</span></button>`,
      ).join("");
      lista.scrollTop = 0;
      $("bancosSemResultado").hidden = bancos.length > 0;
    };

    campoBanco.hidden = true;
    seletor.hidden = false;
    $("rotuloBancoConta").htmlFor = botao.id;
    campoBanco.addEventListener("change", atualizarSeletorBanco);
    campoBanco.addEventListener("invalid", (e) => {
      e.preventDefault();
      if ($("formConta").querySelector(":invalid") !== campoBanco) return;
      botao.setAttribute("aria-invalid", "true");
      $("erroBancoConta").hidden = false;
      botao.focus();
    });
    botao.addEventListener("show.bs.dropdown", () => {
      busca.value = "";
      listar();
    });
    botao.addEventListener("shown.bs.dropdown", () => busca.focus());
    seletor.addEventListener("focusout", (e) => {
      if (e.relatedTarget && !seletor.contains(e.relatedTarget)) menu.hide();
    });
    busca.addEventListener("input", listar);
    busca.addEventListener("keydown", (e) => {
      if (e.key !== "Enter" && e.key !== "ArrowDown") return;
      e.preventDefault();
      const opcao = lista.firstElementChild;
      if (e.key === "ArrowDown") opcao?.focus();
      if (e.key === "Enter" && lista.childElementCount === 1) opcao.click();
    });
    lista.addEventListener("click", (e) => {
      const opcao = e.target.closest("[data-ispb]");
      if (!opcao) return;
      campoBanco.value = opcao.dataset.ispb;
      campoBanco.dispatchEvent(new Event("change", { bubbles: true }));
      menu.hide();
      botao.focus();
    });
    $("modalContas").addEventListener("hidden.bs.modal", () => menu.hide());
  }
  function preencherFormularios() {
    const contas = dados.contas.filter((c) => sim(c.ic_ativa));
    for (const id of [
      "contaMovimento",
      "origemMovimento",
      "destinoMovimento",
      "filtroConta",
    ])
      opcoes(
        id,
        contas,
        "cd_conta_usuario",
        "nm_conta_usuario",
        id === "filtroConta"
          ? "Todas as contas"
          : contas.length
            ? "Selecione"
            : "Cadastre uma conta",
      );
    opcoes(
      "categoriaMeta",
      dados.categorias_saida,
      "cd_categoria_saida",
      "ds_categoria_saida",
    );
    opcoes(
      "formaMovimento",
      dados.formas_pagamento,
      "cd_forma_pagamento",
      "nm_forma_pagamento",
    );
    opcoes("tipoConta", dados.tipos_conta, "cd_tipo_conta", "nm_tipo_conta");
    campoBanco.disabled = !dados.bancos_disponiveis;
    atualizarSeletorBanco();
    $("avisoBancoConta").hidden = dados.bancos_disponiveis;
    opcoes(
      "filtroCartao",
      dados.cartoes,
      "cd_cartao",
      "nm_cartao",
      "Todos os cartões",
    );
    opcoes(
      "filtroCategoria",
      [
        ...dados.categorias_entrada.map((c) => ({
          id: `entrada:${c.cd_categoria_entrada}`,
          nome: `Entrada · ${c.nm_categoria_entrada}`,
        })),
        ...dados.categorias_saida.map((c) => ({
          id: `saida:${c.cd_categoria_saida}`,
          nome: `Saída · ${c.ds_categoria_saida}`,
        })),
      ],
      "id",
      "nome",
      "Todas as categorias",
    );
    $("camposBancarios").hidden = !dados.extensao_disponivel;
    $("camposBancarios")
      .querySelectorAll("input")
      .forEach((c) => {
        c.disabled = !dados.extensao_disponivel;
      });
    $("avisoBancario").textContent = dados.extensao_disponivel
      ? "Informe o saldo atual desta conta."
      : "Agência, número e titular ficam disponíveis após habilitar os detalhes bancários.";
    for (const id of ["formPix", "formCartao"]) {
      $(id).querySelector(".aviso-extensao").hidden = dados.extensao_disponivel;
      $(id).querySelector('[type="submit"]').disabled =
        !dados.extensao_disponivel;
    }
    atualizarMovimento();
  }
  function campoVisivel(id, visivel) {
    $(id).hidden = !visivel;
    $(id)
      .querySelectorAll("input,select")
      .forEach((c) => {
        c.disabled = !visivel;
      });
  }
  function atualizarCartoes() {
    if (!dados) return;
    const cartoes = dados.cartoes.filter(
      (c) => Number(c.id_conta_usuario) === Number($("contaMovimento").value),
    );
    campoVisivel(
      "campoCartaoMovimento",
      $("tipoMovimento").value === "saida" &&
        dados.extensao_disponivel &&
        cartoes.length > 0,
    );
    opcoes("cartaoMovimento", cartoes, "cd_cartao", "nm_cartao", "Sem cartão");
  }
  function atualizarMetasMovimento() {
    const saida = $("tipoMovimento").value === "saida";
    const mes = $("dataMovimento").value.slice(0, 7);
    const metas = dados?.metas_lancamento ?? [];
    const metasDoMes = dados?.vinculo_meta_disponivel
      ? metas.filter((meta) => meta.dt_mes_referencia.slice(0, 7) === mes)
      : [];

    campoVisivel("campoMetaMovimento", saida);
    opcoes("metaMovimento", metasDoMes, "cd_meta_gasto", "nm_meta_gasto", "Sem meta");
    $("metaMovimento").disabled = !saida || !metasDoMes.length;

    let ajuda = "Nenhuma meta cadastrada para o mês da despesa.";
    if (metas.length && !dados.vinculo_meta_disponivel) {
      ajuda = "Aplique a migração de vínculo com metas para habilitar este campo.";
    } else if (metasDoMes.length) {
      ajuda = $("frequenciaMovimento").value === "unica"
        ? "A despesa entra na meta quando for paga."
        : "A meta vale para o primeiro lançamento, quando ele for pago.";
    }
    $("ajudaMetaMovimento").textContent = ajuda;
  }
  function atualizarMovimento() {
    const tipo = $("tipoMovimento").value,
      saida = tipo === "saida",
      transfer = tipo === "transferencia";
    const freq = $("frequenciaMovimento");
    [...freq.options].forEach((o) => {
      if (o.value === "unica") return;
      o.disabled = transfer || (saida
        ? o.value === "fixa" && !dados?.extensao_disponivel
        : !dados?.entradas_recorrentes_disponiveis);
    });
    if (freq.selectedOptions[0]?.disabled) freq.value = "unica";
    freq.disabled = transfer;
    campoVisivel("campoConta", !transfer);
    campoVisivel("campoCategoria", !transfer);
    campoVisivel("camposTransferencia", transfer);
    campoVisivel("camposSaida", saida);
    campoVisivel("campoParcelas", !transfer && freq.value === "parcelada");
    $("descricaoMovimento").required = !transfer;
    $("descricaoMovimento").placeholder = transfer
      ? "Observação (opcional)"
      : saida
        ? "Ex.: Conta de internet"
        : "Ex.: Salário do mês";
    $("descricaoMovimento").maxLength = tipo === "entrada" ? 45 : 60;
    if (dados)
      opcoes(
        "categoriaMovimento",
        saida ? dados.categorias_saida : dados.categorias_entrada,
        saida ? "cd_categoria_saida" : "cd_categoria_entrada",
        saida ? "ds_categoria_saida" : "nm_categoria_entrada",
      );
    $("ajudaMovimento").textContent = transfer
      ? "Registra uma movimentação entre suas contas."
      : !saida
        ? !dados?.entradas_recorrentes_disponiveis
          ? "Aplique a migração de frequências e bancos no Supabase para cadastrar entradas fixas e parceladas."
          : freq.value === "fixa"
            ? "O primeiro lançamento usa a data informada. Confirme os recebimentos seguintes no extrato."
            : freq.value === "parcelada"
              ? "Informe o valor total da entrada. Ele será dividido em parcelas mensais."
              : "Receitas com data futura entram no saldo projetado."
        : freq.value === "parcelada"
          ? "Informe o valor total da compra. Ele será dividido entre as parcelas mensais; somente a primeira pode ser marcada como paga agora."
          : freq.value === "fixa"
            ? "Este valor se repete todo mês, a partir da data informada. Os próximos meses entram no planejamento."
            : $("pagoMovimento").checked
              ? "O pagamento será registrado na data do lançamento."
              : "A despesa ficará em aberto até você marcar o pagamento.";
    atualizarCartoes();
    atualizarMetasMovimento();
  }
  function abrirMovimento(tipo) {
    $("formMovimento").reset();
    $("tipoMovimento").value = tipo;
    $("dataMovimento").value = dados?.hoje || dia(new Date().toISOString());
    $("vencimentoMovimento").value = $("dataMovimento").value;
    atualizarMovimento();
    bootstrap.Modal.getOrCreateInstance($("modalMovimento")).show();
  }
  function abrirConta(id = null) {
    const f = $("formConta");
    f.reset();
    $("idConta").value = id || "";
    $("tituloNovaConta").textContent = id ? "Editar conta" : "Adicionar conta";
    if (id && dados) {
      const c = dados.contas.find(
          (c) => Number(c.cd_conta_usuario) === Number(id),
        ),
        d = detalhes(id);
      if (!c) return;
      $("nomeConta").value = c.nm_conta_usuario;
      $("tipoConta").value = c.id_tipo_conta;
      campoBanco.value = c.cd_ispb_banco || "sem-banco";
      $("saldoConta").value = moedaCampo.format(Number(c.vl_saldo_conta_usuario));
      $("titularConta").value = d.nm_titular || "";
      $("agenciaConta").value = d.ds_agencia || "";
      $("numeroConta").value = d.ds_numero_conta || "";
    }
    atualizarSeletorBanco();
    bootstrap.Modal.getOrCreateInstance($("modalContas")).show();
  }
  function limparFiltros() {
    filtros = {};
    $("formFiltro").reset();
    $("buscaExtrato").value = "";
    atualizarExtrato();
  }
  function irExtrato(conta, cartao = "") {
    filtros = { conta: String(conta), cartao: String(cartao) };
    $("buscaExtrato").value = "";
    periodo = "90";
    atualizarPeriodo();
    atualizarExtrato();
    mostrarPagina("extrato");
  }
  function atualizarPeriodo() {
    todos("[data-periodo]").forEach((b) => {
      const ativo = b.dataset.periodo === periodo;
      b.classList.toggle("active", ativo);
      b.setAttribute("aria-pressed", String(ativo));
    });
  }
  function renderizar() {
    renderizarContasPagar();
    renderizarMetas();
    renderizarResumo();
    renderizarListaContas();
    atualizarExtrato();
    atualizarEstatisticas();
    preencherFormularios();
    if (pagina === "conta") renderizarDetalhes();
  }

  document.addEventListener("click", async (e) => {
    const rota = e.target.closest("[data-rota]"),
      conta = e.target.closest("[data-conta]");
    if (
      (rota || conta) &&
      !e.ctrlKey &&
      !e.metaKey &&
      !e.shiftKey &&
      e.button === 0
    ) {
      e.preventDefault();
      mostrarPagina(conta ? "conta" : rota.dataset.rota, conta?.dataset.conta);
    }
    const novo = e.target.closest("[data-novo]");
    if (novo) abrirMovimento(novo.dataset.novo);
    if (e.target.closest("[data-adicionar-conta]")) abrirConta();
    const editar = e.target.closest("[data-editar-conta]");
    if (editar) abrirConta(editar.dataset.editarConta);
    if (
      e.target.closest("[data-adicionar-pix]") &&
      dados?.contas.some((c) => Number(c.cd_conta_usuario) === Number(contaId))
    ) {
      $("formPix").reset();
      $("contaPix").value = contaId;
      bootstrap.Modal.getOrCreateInstance($("modalPix")).show();
    }
    if (
      e.target.closest("[data-adicionar-cartao]") &&
      dados?.contas.some((c) => Number(c.cd_conta_usuario) === Number(contaId))
    ) {
      $("formCartao").reset();
      $("contaCartao").value = contaId;
      campoVisivel("campoDiaCartao", false);
      bootstrap.Modal.getOrCreateInstance($("modalCartao")).show();
    }
    const gastos = e.target.closest("[data-gastos-cartao]");
    if (gastos) irExtrato(contaId, gastos.dataset.gastosCartao);
    if (e.target.closest("[data-extrato-conta]") && contaId) irExtrato(contaId);
    const copiar = e.target.closest("[data-copiar-pix]");
    if (copiar && dados) {
      const chave = dados.chaves_pix.find(
        (p) => Number(p.cd_chave_pix) === Number(copiar.dataset.copiarPix),
      );
      try {
        await navigator.clipboard.writeText(chave.ds_chave);
        sucesso("Chave Pix copiada.");
      } catch {
        aviso(
          "Não foi possível copiar automaticamente. Selecione a chave para copiar.",
        );
      }
    }
    const botao = e.target.closest("[data-pagar], [data-receber]");
    if (!botao || salvando || !dados) return;
    const { pagar, receber, mes } = botao.dataset;
    const fixa = pagar?.startsWith("fixa-");
    salvando = true;
    botao.disabled = true;
    try {
      await api({
        method: "POST",
        body: JSON.stringify({
          acao: receber ? "receber_entrada_fixa" : fixa ? "pagar_fixa" : "pagar",
          id: receber || (fixa ? pagar.slice(5) : pagar),
          mes: mes || dados.mes,
        }),
      });
      sucesso(receber ? "Recebimento registrado." : "Pagamento registrado.");
      await carregar();
    } catch (erro) {
      aviso(erro.message);
    } finally {
      salvando = false;
      botao.disabled = false;
    }
  });
  for (const id of [
    "formMovimento",
    "formMeta",
    "formConta",
    "formPix",
    "formCartao",
  ])
    $(id).addEventListener("submit", async (e) => {
      e.preventDefault();
      if (salvando) return;
      const form = e.currentTarget,
        erro = form.querySelector(".erro-formulario");
      erro.classList.add("d-none");
      if (!dados) {
        erro.textContent = "Carregue os dados antes de continuar.";
        erro.classList.remove("d-none");
        return;
      }
      const corpo = Object.fromEntries(new FormData(form));
      for (const campo of form.querySelectorAll("[data-dinheiro]"))
        if (campo.name in corpo) corpo[campo.name] = dinheiroParaApi(corpo[campo.name]);
      if (corpo.acao === "saida") corpo.pago = $("pagoMovimento").checked;
      if (
        corpo.acao === "transferencia" &&
        corpo.id_conta_origem === corpo.id_conta_destino
      ) {
        erro.textContent = "Escolha contas diferentes para origem e destino.";
        erro.classList.remove("d-none");
        return;
      }
      const botao = form.querySelector('[type="submit"]'),
        modal = form.closest(".modal");
      salvando = true;
      botao.disabled = true;
      botao.textContent = "Salvando…";
      modal.dataset.enviando = "true";
      modal.querySelectorAll("[data-bs-dismiss]").forEach((b) => {
        b.disabled = true;
      });
      try {
        await api({ method: "POST", body: JSON.stringify(corpo) });
        if (corpo.mes || corpo.data)
          $("mesReferencia").value = corpo.mes || corpo.data.slice(0, 7);
        form.reset();
        delete modal.dataset.enviando;
        bootstrap.Modal.getInstance(modal)?.hide();
        sucesso("Registro salvo com sucesso.");
        await carregar();
      } catch (e) {
        erro.textContent = e.message;
        erro.classList.remove("d-none");
      } finally {
        salvando = false;
        delete modal.dataset.enviando;
        botao.disabled =
          !dados ||
          (id === "formMeta" && !dados.metas_disponiveis) ||
          (["formPix", "formCartao"].includes(id) &&
            !dados.extensao_disponivel);
        botao.textContent = "Confirmar";
        modal.querySelectorAll("[data-bs-dismiss]").forEach((b) => {
          b.disabled = false;
        });
      }
    });
  todos(".modal").forEach((m) => {
    m.addEventListener("show.bs.modal", () => {
      m.querySelector(".erro-formulario")?.classList.add("d-none");
      if (m.id === "modalMeta") $("mesMeta").value = $("mesReferencia").value;
      if (m.id === "modalFiltro") {
        $("formFiltro").reset();
        for (const [k, v] of Object.entries(filtros))
          if ($("formFiltro").elements[k])
            $("formFiltro").elements[k].value = v;
      }
    });
    m.addEventListener("shown.bs.modal", () =>
      m
        .querySelector(
          'input:not([type="hidden"]):not(:disabled),select:not(:disabled)',
        )
        ?.focus(),
    );
    m.addEventListener("hide.bs.modal", (e) => {
      if (m.dataset.enviando === "true") e.preventDefault();
    });
  });
  $("cadastrarContaMovimento").addEventListener("click", () => {
    voltarMovimento = true;
    $("modalMovimento").addEventListener(
      "hidden.bs.modal",
      () => abrirConta(),
      { once: true },
    );
    bootstrap.Modal.getInstance($("modalMovimento")).hide();
  });
  $("modalContas").addEventListener("hidden.bs.modal", () => {
    if (voltarMovimento) {
      voltarMovimento = false;
      bootstrap.Modal.getOrCreateInstance($("modalMovimento")).show();
    }
  });
  $("formFiltro").addEventListener("submit", (e) => {
    e.preventDefault();
    filtros = Object.fromEntries(new FormData(e.currentTarget));
    atualizarExtrato();
    bootstrap.Modal.getInstance($("modalFiltro"))?.hide();
  });
  $("limparFiltros").addEventListener("click", limparFiltros);
  $("buscaExtrato").addEventListener("input", atualizarExtrato);
  todos("[data-periodo]").forEach((b) =>
    b.addEventListener("click", () => {
      periodo = b.dataset.periodo;
      atualizarPeriodo();
      atualizarExtrato();
    }),
  );
  for (const campo of todos("[data-dinheiro]")) {
    campo.addEventListener("focus", () => {
      campo.value = dinheiroParaApi(campo.value).replace(".", ",");
    });
    campo.addEventListener("input", (e) => {
      const bruto = campo.value;
      const filtrado = bruto.replace(/[^\d.,-]/g, "");
      const negativo = campo.dataset.dinheiro === "saldo" && filtrado.startsWith("-");
      let numero = filtrado.replace(/-/g, "");
      const colouMilhares = e.inputType === "insertFromPaste" && agrupado.test(numero);
      numero = numero.includes(",") || colouMilhares ? numero.replace(/\./g, "") : numero.replace(".", ",");
      const [inteiro, ...decimais] = numero.split(",");
      const limpo = (negativo ? "-" : "") + inteiro +
        (decimais.length ? "," + decimais.join("").replace(/\./g, "") : "");
      if (bruto !== limpo) {
        const posicao = Math.max(0, campo.selectionStart + limpo.length - bruto.length);
        campo.value = limpo;
        campo.setSelectionRange(posicao, posicao);
      }
    });
    campo.addEventListener("blur", () => {
      const numero = dinheiroParaApi(campo.value);
      if (/^-?(?:\d{1,9}(?:\.\d{0,2})?|\.\d{1,2})$/.test(numero))
        campo.value = moedaCampo.format(Number(numero));
    });
  }
  for (const id of ["tipoMovimento", "frequenciaMovimento", "pagoMovimento"])
    $(id).addEventListener("change", atualizarMovimento);
  $("dataMovimento").addEventListener("change", atualizarMetasMovimento);
  $("contaMovimento").addEventListener("change", atualizarCartoes);
  $("tipoCartao").addEventListener("change", () =>
    campoVisivel("campoDiaCartao", $("tipoCartao").value !== "debito"),
  );
  $("periodoEstatisticas").addEventListener("change", atualizarEstatisticas);
  $("mesReferencia").addEventListener("change", carregar);
  $("tentarNovamente").addEventListener("click", carregar);
  $("alternarProjecao").addEventListener("click", () => {
    projetado = !projetado;
    renderizarResumo();
  });
  window.addEventListener("popstate", () => {
    const p = new URLSearchParams(location.search);
    mostrarPagina(p.get("rota"), p.get("id"), false);
  });
  document.addEventListener("error", (e) => {
    if (e.target.matches?.(".banco-marca > img")) e.target.remove();
  }, true);
  ativarSeletorBanco();
  mostrarPagina(pagina, contaId, false);
  carregar();
})();

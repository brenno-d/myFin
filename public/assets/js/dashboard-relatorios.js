function criarRelatorios({
  $, reais, centavos, sim, esc, dia, dataBR, mesNome,
  categoria, forma, nomeConta, contaEmLinha, vazio,
}) {
  function movimentos(dados) {
    return [
      ...dados.historico_entradas.map((e) => ({
        id: e.cd_entrada ?? 0,
        tipo: "entrada",
        descricao: e.ds_motivo_entrada,
        valor: centavos(e.vl_entrada),
        data: e.dt_entrada,
        conta: e.id_conta_usuario,
        categoria:
          categoria("entrada", e.id_categoria_entrada) || "Sem categoria",
        categoriaId: `entrada:${e.id_categoria_entrada}`,
        metodo: "Não informado",
        efetivado: !e.projetada && dia(e.dt_entrada) <= dados.hoje,
        parcela: e.nr_parcela,
        fixa: e.id_entrada_fixa,
        projetada: e.projetada,
      })),
      ...dados.historico_saidas.map((s) => ({
        id: s.cd_saida,
        tipo: "saida",
        descricao: s.ds_motivo_saida,
        valor: centavos(s.vl_saida),
        data: s.dt_saida,
        conta: s.id_conta_usuario,
        categoria: categoria("saida", s.id_categoria_saida) || "Sem categoria",
        categoriaId: `saida:${s.id_categoria_saida}`,
        metodo: forma(s.id_forma_pagamento),
        efetivado:
          sim(s.ic_pago) && dia(s.dt_pagamento || s.dt_saida) <= dados.hoje,
        pago: sim(s.ic_pago),
        parcela: s.nr_parcela,
        cartao: s.id_cartao,
      })),
      ...dados.transferencias.map((t) => ({
        id: t.cd_transferencia,
        tipo: "transferencia",
        descricao: t.ds_observacao || "Transferência entre contas",
        valor: centavos(t.vl_transferencia),
        data: t.dt_transferencia,
        conta: t.id_conta_origem,
        destino: t.id_conta_destino,
        categoria: "Transferência",
        categoriaId: "transferencia",
        metodo: "Entre contas",
        efetivado: dia(t.dt_transferencia) <= dados.hoje,
      })),
    ].sort((a, b) => new Date(b.data) - new Date(a.data) || b.id - a.id);
  }
  function ultimos90Dias(dados) {
    let fim = dados.hoje;
    if (dados.mes !== dados.hoje.slice(0, 7)) {
      const [ano, mes] = dados.mes.split("-").map(Number);
      const ultimoDia = new Date(ano, mes, 0).getDate();
      fim = `${dados.mes}-${ultimoDia}`;
    }

    const inicio = new Date(`${fim}T12:00:00`);
    inicio.setDate(inicio.getDate() - 89);
    return { inicio: dia(inicio.toISOString()), fim };
  }
  function extratoHTML(itens) {
    if (!itens.length)
      return vazio(
        "Nenhuma movimentação encontrada",
        "Os lançamentos deste período aparecerão aqui.",
      );
    const grupos = new Map();
    for (const item of itens) {
      const d = dia(item.data);
      if (!grupos.has(d)) grupos.set(d, []);
      grupos.get(d).push(item);
    }
    return [...grupos]
      .map(
        ([data, linhas]) =>
          `<section class="extrato-dia"><h3 class="extrato-data">${esc(dataBR(data))}</h3><div class="tabela-container"><table class="tabela tabela-extrato"><thead><tr><th><span class="visually-hidden">Tipo</span></th><th>Valor</th><th>Descrição</th><th>Método pag.</th><th>Horário</th><th>Categoria</th><th>Conta</th><th>Status</th><th><span class="visually-hidden">Ações</span></th></tr></thead><tbody>${linhas
            .map((m) => {
              const icon =
                m.tipo === "entrada"
                  ? "bi-arrow-down-left"
                  : m.tipo === "saida"
                    ? "bi-arrow-up-right"
                    : "bi-arrow-left-right";
              const hora = m.projetada ? "—" : new Date(m.data).toLocaleTimeString("pt-BR", {
                timeZone: "America/Sao_Paulo",
                hour: "2-digit",
                minute: "2-digit",
              });
              const status = m.efetivado
                ? m.tipo === "saida"
                  ? "Paga"
                  : m.tipo === "entrada"
                    ? "Recebida"
                    : "Efetivada"
                : m.tipo === "saida" && !m.pago
                  ? "Em aberto"
                  : "Prevista";
              let acao = "";
              if (m.tipo === "saida" && !m.pago)
                acao = `<button class="btn-icone" data-pagar="${Number(m.id)}" type="button" title="Marcar como paga" aria-label="Marcar ${esc(m.descricao)} como paga"><i class="bi bi-check2-circle" aria-hidden="true"></i></button>`;
              if (m.projetada)
                acao = `<button class="btn-icone" data-receber="${Number(m.fixa)}" data-mes="${esc(data.slice(0, 7))}" type="button" title="Confirmar recebimento" aria-label="Confirmar recebimento de ${esc(m.descricao)}"><i class="bi bi-check2-circle" aria-hidden="true"></i></button>`;
              const frequencia = m.parcela
                ? `<small>Parcela ${Number(m.parcela)}</small>`
                : m.fixa ? "<small>Fixa mensal</small>" : "";
              return `<tr><td><i class="bi ${icon} tipo-transacao ${m.tipo}" role="img" aria-label="${m.tipo === "entrada" ? "Entrada" : m.tipo === "saida" ? "Saída" : "Transferência"}"></i></td><td><strong class="${m.tipo === "entrada" ? "positivo" : m.tipo === "saida" ? "negativo" : ""}">${m.tipo === "entrada" ? "+" : m.tipo === "saida" ? "−" : ""} ${reais(m.valor)}</strong></td><td>${esc(m.descricao)}${frequencia}</td><td>${esc(m.metodo)}</td><td>${esc(hora)}</td><td>${esc(m.categoria)}</td><td>${contaEmLinha(m.conta)}${m.destino ? `<small>${contaEmLinha(m.destino, "Para ")}</small>` : ""}</td><td><span class="status-lancamento ${!m.efetivado ? "pendente" : ""}">${status}</span></td><td class="acao-linha">${acao}</td></tr>`;
            })
            .join("")}</tbody></table></div></section>`,
      )
      .join("");
  }
  function renderizarExtrato(dados, filtros, periodo) {
    if (!dados) return;
    const busca = $("buscaExtrato").value.trim().toLocaleLowerCase("pt-BR");
    const { inicio, fim } = ultimos90Dias(dados);
    const itens = movimentos(dados).filter((movimento) => {
      const data = dia(movimento.data);
      const dentroDoPeriodo =
        periodo === "mes" ? data.slice(0, 7) === dados.mes : data >= inicio && data <= fim;

      if (!dentroDoPeriodo) return false;
      if (filtros.tipo && movimento.tipo !== filtros.tipo) return false;
      if (filtros.status && movimento.efetivado !== (filtros.status === "efetivado")) return false;
      if (filtros.conta && !movimentoDaConta(movimento, filtros.conta)) return false;
      if (filtros.categoria && movimento.categoriaId !== filtros.categoria) return false;
      if (filtros.cartao && Number(movimento.cartao) !== Number(filtros.cartao)) return false;
      if (!busca) return true;

      const origem = nomeConta(movimento.conta);
      const destino = movimento.destino ? nomeConta(movimento.destino) : "";
      const texto = `${movimento.descricao} ${origem} ${destino}`;
      return texto.toLocaleLowerCase("pt-BR").includes(busca);
    });
    $("listaExtrato").innerHTML = extratoHTML(itens);
    $("quantidadeLancamentos").textContent =
      `${itens.length} lançamento${itens.length === 1 ? "" : "s"}`;
    let entradas = 0;
    let saidas = 0;
    for (const movimento of itens) {
      if (movimento.tipo === "entrada") entradas += movimento.valor;
      if (movimento.tipo === "saida") saidas += movimento.valor;
    }
    $("resumoExtrato").innerHTML =
      `<span>Entradas <strong class="positivo">${reais(entradas)}</strong></span><span>Saídas <strong class="negativo">${reais(saidas)}</strong></span><span>Resultado dos lançamentos <strong>${reais(entradas - saidas)}</strong></span>`;
    const quantidadeFiltros = Object.values(filtros).filter(Boolean).length;
    $("contadorFiltros").hidden = !quantidadeFiltros;
    $("contadorFiltros").textContent = `(${quantidadeFiltros})`;
    $("limparFiltros").hidden = !(quantidadeFiltros || busca);
  }

  function movimentoDaConta(movimento, idConta) {
    const id = Number(idConta);
    return Number(movimento.conta) === id || Number(movimento.destino) === id;
  }

  function renderizarExtratoDaConta(dados, contaId) {
    const { inicio, fim } = ultimos90Dias(dados);
    const itens = movimentos(dados).filter((movimento) => {
      const data = dia(movimento.data);
      return movimentoDaConta(movimento, contaId) && data >= inicio && data <= fim;
    });
    $("extratoConta").innerHTML = extratoHTML(itens);
  }

  function renderizarEstatisticas(dados) {
    if (!dados) return;
    renderizarGastosFixos(dados);
    renderizarHistorico(dados);
  }

  function renderizarGastosFixos(dados) {
    const { fixas, total_fixas: total, categorias } = dados.estatisticas;
    const cores = [
      "#8180f6",
      "#f25ca1",
      "#ab58bf",
      "#cba2e9",
      "#8bcda9",
      "#e4ce75",
    ];
    $("totalFixos").textContent = reais(total);
    $("quantidadeFixos").textContent =
      `${fixas.length} gasto${fixas.length === 1 ? "" : "s"} fixo${fixas.length === 1 ? "" : "s"} em ${mesNome(dados.mes)}`;
    let acumulado = 0;
    const fatias = categorias.map(([, valor], i) => {
      const inicio = acumulado;
      acumulado += (valor / total) * 100;
      return `${cores[i % cores.length]} ${inicio}% ${acumulado}%`;
    });
    $("graficoCategorias").style.background = total
      ? `conic-gradient(${fatias.join(",")})`
      : "#eef0ec";
    $("categoriasTotal").textContent = reais(total);
    $("graficoCategorias").setAttribute(
      "aria-label",
      categorias.length
        ? categorias
            .map(([id, v]) => `${categoria("saida", id)}: ${reais(v)}`)
            .join(". ")
        : "Nenhum gasto fixo no mês",
    );
    $("legendaCategorias").innerHTML = categorias.length
      ? categorias
          .map(
            ([id, v], i) =>
              `<div class="legenda-item"><i style="background:${cores[i % cores.length]}" aria-hidden="true"></i><span>${esc(categoria("saida", id) || "Sem categoria")}</span><strong>${Math.round((v / total) * 100)}% · ${reais(v)}</strong></div>`,
          )
          .join("")
      : '<p class="texto-suave text-center">Cadastre uma saída com frequência fixa para acompanhar suas categorias.</p>';
    $("listaFixos").innerHTML = fixas
      .map(
        (f) =>
          `<div class="fixo-item"><span>${esc(f.nm_saida_fixa)} · dia ${Number(f.dt_dia_saida_fixa)}</span><strong>${reais(centavos(f.vl_saida_fixa))}</strong></div>`,
      )
      .join("");
  }

  function renderizarHistorico(dados) {
    const meses = Number($("periodoEstatisticas").value);
    const serie = dados.estatisticas.historico.slice(-meses).map((item) => {
      const data = new Date(item.mes + "-01T12:00:00");
      const nome = data.toLocaleDateString("pt-BR", { month: "short" }).replace(".", "");
      return { ...item, nome };
    });
    const max = Math.max(...serie.map((s) => s.valor), 1),
      historicoTotal = serie.reduce((t, s) => t + s.valor, 0);
    $("tituloHistorico").textContent = `Gastos nos últimos ${meses} meses`;
    $("totalHistorico").textContent = reais(historicoTotal);
    $("graficoHistorico").innerHTML = serie
      .map(
        (s) =>
          `<div class="historico-coluna"><strong>${reais(s.valor)}</strong><div class="historico-barra" style="height:${(s.valor / max) * 80}%"></div><span>${esc(s.nome)}</span></div>`,
      )
      .join("");
    $("graficoHistorico").setAttribute(
      "aria-label",
      serie.map((s) => `${mesNome(s.mes)}: ${reais(s.valor)}`).join(". "),
    );
    $("notaHistorico").textContent = historicoTotal
      ? `${mesNome(serie[0].mes)} a ${mesNome(serie.at(-1).mes)}`
      : "Nenhuma despesa paga neste período.";
  }

  return { renderizarExtrato, renderizarExtratoDaConta, renderizarEstatisticas };
}

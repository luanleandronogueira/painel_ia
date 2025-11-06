async function enviaDados() {
  const input = document.getElementById("pdfInput");
  const loading = document.getElementById("loading");
  const resultado = document.getElementById("resultado");

  if (!input.files[0]) {
    alert("Por favor, selecione um PDF antes de enviar!");
    return;
  }

  // Mostrar o efeito mágico enquanto processa
  loading.classList.remove("d-none");
  resultado.classList.add("d-none");
  iniciarEfeitoDigitacao("Transcrevendo com IA... ✨");

  try {
    const base64 = await toBase64(input.files[0]);

    const resp = await fetch("api_processa_licitacao.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ pdf: base64, tokken: "itsolit" })
    });

    // ⚙️ Verifica se a resposta é JSON válida
    const text = await resp.text();
    console.log("🔍 Resposta bruta do servidor:", text);

    let data;
    try {
      data = JSON.parse(text);
    } catch (e) {
      throw new Error("Resposta não é um JSON válido. Verifique o PHP.");
    }

    // Esconder o loader
    loading.classList.add("d-none");

    // ✅ Se a IA retornou um array com os dados esperados
    if (data && Array.isArray(data)) {
      resultado.classList.remove("d-none");

      // Preencher os campos (de acordo com o retorno da IA)
      document.getElementById("data_ato").value = data[0]?.data_ato || "";
      document.getElementById("vereador").value = data[1]?.vereador || "";
      document.getElementById("ementa").value = data[2]?.ementa || "";
      document.getElementById("justificativa").value = data[3]?.justificativa || "";

      // Efeito de cascata
      animarCascata(resultado);
    } else {
      alert("Não foi possível processar o PDF. Verifique se é legível.");
    }

  } catch (erro) {
    console.error("⚠️ Erro no envio:", erro);
    alert("Ocorreu um erro ao processar o PDF. Verifique o console.");
    loading.classList.add("d-none");
  }
}

// ======= Funções auxiliares =======

// Converte o arquivo para Base64
function toBase64(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.readAsDataURL(file);
    reader.onload = () => resolve(reader.result.split(",")[1]);
    reader.onerror = (error) => reject(error);
  });
}

// Efeito de digitação no texto do loader
function iniciarEfeitoDigitacao(texto) {
  const loading = document.getElementById("loading");
  const p = loading.querySelector("p");
  p.textContent = ""; // limpa o texto anterior

  let i = 0;
  const velocidade = 50; // milissegundos por caractere

  const intervalo = setInterval(() => {
    if (i < texto.length) {
      p.textContent += texto.charAt(i);
      i++;
    } else {
      clearInterval(intervalo);
    }
  }, velocidade);
}

// Anima os campos aparecendo em cascata
function animarCascata(container) {
  const campos = container.querySelectorAll("div.mb-3");
  campos.forEach((campo, index) => {
    campo.style.opacity = "0";
    campo.style.transform = "translateY(20px)";
    campo.style.transition = "all 0.6s ease";
    setTimeout(() => {
      campo.style.opacity = "1";
      campo.style.transform = "translateY(0)";
    }, 200 * index);
  });
}

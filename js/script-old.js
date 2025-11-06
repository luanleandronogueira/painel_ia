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

  try {
    const base64 = await toBase64(input.files[0]);

    const resp = await fetch("api_processa_requerimento.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ pdf: base64, tokken: "itsolit" })
    });

    const data = await resp.json();

    // Esconder o loader
    loading.classList.add("d-none");

    if (data && Array.isArray(data)) {
      // Mostrar a div de resultado
      resultado.classList.remove("d-none");

      // Preencher os campos (de acordo com a estrutura que a IA retorna)
      document.getElementById("data_ato").value = data[0]?.data_ato || "";
      document.getElementById("vereador").value = data[1]?.vereador || "";
      document.getElementById("ementa").value = data[2]?.ementa || "";
      document.getElementById("justificativa").value = data[3]?.justificativa || "";
    } else {
      alert("Não foi possível processar o PDF. Verifique se é legível.");
    }

  } catch (erro) {
    console.error(erro);
    alert("Ocorreu um erro ao processar o PDF.");
    loading.classList.add("d-none");
  }
}

function toBase64(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.readAsDataURL(file);
    reader.onload = () => resolve(reader.result.split(",")[1]);
    reader.onerror = (error) => reject(error);
  });
}



// let pdf = null;

// document.getElementById("pdfInput").addEventListener("change", (event) => {
//   pdf = event.target.files[0];
//   console.log("Arquivo selecionado:", pdf?.name);
// });

// async function enviaDados() {
//   var API = "api_processa_requerimento.php";

//   base64 = await toBase64(pdf);

//   // console.log(base64)

//   fetch(API, {
//     method: "POST",
//     headers: { "Content-Type": "application/json" },
//     body: JSON.stringify({
//       pdf: base64,
//       nome: "meuArquivo.pdf",
//       tokken: "itsolit",
//     }),
//   })
//     .then((response) => {
//       console.log("Response", response);
//       return response.json();
//     })
//     .then((dados) => {
//       console.log("dados: ", dados);
//     })
//     .catch((error) => {
//       console.log(error);
//     });
// }

// function toBase64(file) {
//   return new Promise((resolve, reject) => {
//     const reader = new FileReader();
//     reader.readAsDataURL(file);
//     reader.onload = () => resolve(reader.result.split(",")[1]); // remove o prefixo data:...
//     reader.onerror = (error) => reject(error);
//   });
// }

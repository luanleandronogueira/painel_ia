<?php

require 'ConexaoModel.php';

class PdfModel
{

    private int $id;
    private Conexao $conexao;
    private $conn;
    private $nome_arquivo;
    private $base64_;

    public function __construct()
    {
        $this->conexao = new Conexao;
        $this->conn = $this->conexao->Conexao();
    }

    public function inserir_pdf($nome_arquivo, $base64_)
    {
        try {

            $query = "INSERT INTO pdf (nome_arquivo, base64_) VALUES (:nome_arquivo, :base64_)";

            $stmt = $this->conn->prepare($query);

            $stmt->bindValue(':nome_arquivo', $nome_arquivo);
            $stmt->bindValue(':base64_', $base64_);

            return $stmt->execute();

        } catch (PDOException $e) {

            return $e->getMessage();
        }
    }
}

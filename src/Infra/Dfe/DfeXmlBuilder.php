<?php
namespace Contabipro\ApiV1\Infra\Dfe;

use Contabipro\ApiV1\Contracts\Dfe\DfeXmlBuilderPort;
use DOMDocument;
use DOMElement;

/**
 * Converte array PHP -> XML (sem SOAP), baseado na sua array_to_xml atual.
 */
final class DfeXmlBuilder implements DfeXmlBuilderPort
{
    /**
     * Recebe o payload já ajustado (pré-fase), cria o XML.
     */
    public function fromArray(array $payload): string
    {
        // Cria documento base
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = false;

        // Constrói a árvore
        $xml = $this->arrayToXml($payload, $dom);

        return $xml;
    }

    /**
     * Replica a ideia do seu método array_to_xml(), em versão de classe.
     * - Se $document for DOMDocument: garante raiz.
     * - Se for DOMElement: insere filhos.
     */
    private function arrayToXml(array $data, DOMDocument|DOMElement $document): string
    {
        if ($document instanceof DOMDocument) {
            $node = $document->documentElement;

            // Se não houver raiz, cria a partir da primeira (e única) chave
            if ($node === null) {
                if (count($data) === 1) {
                    $rootName = array_key_first($data);
                    $rootData = $data[$rootName];
                    $root = $document->createElement($rootName);
                    $document->appendChild($root);
                    return $this->arrayToXml((array)$rootData, $root);
                } else {
                    // Fallback: cria 'root'
                    $root = $document->createElement('root');
                    $document->appendChild($root);
                    $node = $root;
                }
            }
        } else {
            $node = $document;
        }

        // Itera o array e monta nós/atributos
        foreach ($data as $key => $value) {
            // Atributos especiais
            if ($key === '@attributes' && is_array($value)) {
                foreach ($value as $attr => $val) {
                    $node->setAttribute($attr, htmlspecialchars((string)$val));
                }
                continue;
            }

            // Arrays
            if (is_array($value)) {
                // Lista (índices numéricos)
                if (array_keys($value) === range(0, count($value) - 1)) {
                    foreach ($value as $item) {
                        $child = $node->ownerDocument->createElement((string)$key);
                        $node->appendChild($child);
                        $this->arrayToXml((array)$item, $child);
                    }
                } else {
                    // Associativo
                    $child = $node->ownerDocument->createElement((string)$key);
                    $node->appendChild($child);
                    $this->arrayToXml($value, $child);
                }
                continue;
            }

            // Valor simples
            $child = $node->ownerDocument->createElement((string)$key, htmlspecialchars((string)$value));
            $node->appendChild($child);
        }

        // Retorna o XML como string
        $doc = ($document instanceof DOMDocument) ? $document : $document->ownerDocument;
        return (string)$doc->saveXML();
    }
}
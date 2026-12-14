<h1>TOTP QR: desenhar o código QR localmente</h1>

O código QR da página de configuração da verificação em duas etapas é desenhado por este plugin **no navegador**. Sem ele, a página de configuração mostra apenas o texto da chave e o usuário a digita manualmente.

Por que um plugin separado: antes, o endereço `otpauth://` era embutido na URL de um serviço de QR de terceiros — ou seja, a chave de verificação era enviada à outra parte. Agora a chave não sai do site.

## Instalar

Incluído no pacote e ativado por padrão; **não requer nenhuma configuração** nem criação de tabelas.

## Como funciona

O plugin fornece um objeto global:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

A página de configuração do núcleo (componente Vue `TotpSection`) desenha um `<svg>` ao receber `{size, path}`; sem isso, ela cai para «não foi possível carregar o código QR, digite a chave manualmente». Portanto:

- Plugin desativado → degradação da função, sem erro.
- Plugin não carrega → como acima.
- Quer trocar a implementação (por exemplo, uma biblioteca de QR em WebAssembly) → basta manter esta interface.

Ele é registrado para carregar apenas nas duas páginas `/settings` e `/recovery/secure`; em nenhum outro lugar.

## Notas de implementação

O codificador é embutido (`assets/qr.js`): modo byte, nível de correção M, versões 1–10, seleção automática de máscara. Sem dependências externas, sem requisições de rede e não lê nada além de `window`.

## Armadilhas

- **Não carregue `qr.js` manualmente em outras páginas**: ele registra um objeto global; carregar repetidamente não tem sentido.
- **Não escreva a chave em `console.log`**: o erro mais fácil de cometê-lo ao depurar o QR; o console do navegador pode ser capturado em tela e lido por plugins.
- **Tema escuro**: o código QR precisa ser escaneado sobre fundo branco; o núcleo já cuidou da cor de fundo; ao mexer nos estilos, não escureça o fundo.
- **O tamanho da chave determina a versão**: chaves muito longas (\>32 bytes) usam versões superiores; `qr.js` suporta até a versão 10; mais longas não são desenhadas.

## Lista de verificação

- [ ] Em `/settings` aparece um código QR
- [ ] Escanear com o celular adiciona-o ao aplicativo autenticador
- [ ] Após desativar o plugin, a página não gera erro (degradação para entrada manual)
- [ ] A chave não é impressa no console pela página

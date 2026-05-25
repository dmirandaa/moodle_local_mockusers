# local_mockusers — Gerador de Usuários Mock para Moodle

Plugin local para Moodle 3.8+ que expõe um **Web Service** para criar usuários fictícios em massa, com nomes únicos, e-mails válidos e, opcionalmente, CPFs brasileiros válidos atribuídos a um campo de perfil personalizado.

---

## Requisitos

| Item   | Versão mínima |
| ------ | ------------- |
| Moodle | 3.8           |
| PHP    | 7.2           |

---

## Instalação

1. Copie a pasta `local/mockusers/` para dentro do diretório `local/` da sua instalação Moodle:

   ```
   /caminho/do/moodle/local/mockusers/
   ```

2. Crie o arquivo de configuração a partir do exemplo incluído no repositório:

   ```bash
   cp local/mockusers/.env.example local/mockusers/.env
   ```

   Abra o arquivo `.env` e ajuste os valores conforme necessário (veja a seção [Configuração via `.env`](#configuração-via-env)).

3. Acesse o Moodle como administrador e vá em:
   **Administração do site → Notificações**
   Execute a atualização do banco de dados quando solicitado.

4. Habilite os Web Services em:
   **Administração do site → Plugins → Web services → Visão geral**
   Siga os passos do assistente para habilitar REST e/ou SOAP.

5. Crie um token de acesso em:
   **Administração do site → Servidor → Web services → Gerenciar tokens**
   - Selecione o serviço **Mock User Generator Service**
   - Escolha o usuário administrador (ou um usuário com a capacidade `moodle/user:create`)
   - Copie o token gerado

---

## Função Web Service

### `local_mockusers_create_mock_users`

Cria um lote de usuários fictícios com nomes completos únicos e endereços de e-mail exclusivos.

#### Parâmetros

| Parâmetro  | Tipo     | Obrigatório | Padrão | Descrição                                                                                                                                                                                                                  |
| ---------- | -------- | ----------- | ------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `quantity` | inteiro  | Sim         | —      | Quantidade de usuários a criar. Valor entre **1** e **500**.                                                                                                                                                               |
| `add_cpf`  | booleano | Não         | `0`    | Se `1`, verifica se o campo de perfil personalizado definido em `CPF_FIELD_SHORTNAME` (arquivo `.env`) existe e, caso exista, atribui um CPF brasileiro válido (somente dígitos) a cada usuário criado.                    |
| `courseid` | inteiro  | Não         | `0`    | ID de um curso existente. Quando fornecido (valor > 0), cada usuário criado é matriculado nesse curso como **estudante** via matrícula manual.                                                                             |
| `groupid`  | inteiro  | Não         | `0`    | ID de um grupo existente **dentro do curso** informado em `courseid`. Quando fornecido, cada usuário matriculado é também adicionado a esse grupo. Requer que `courseid` seja válido; caso contrário, um erro é retornado. |

#### Retorno

Array de objetos, um por usuário criado:

| Campo                | Tipo     | Descrição                                                                                                                     |
| -------------------- | -------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `id`                 | inteiro  | ID interno do usuário no Moodle.                                                                                              |
| `username`           | texto    | Nome de usuário gerado (ex.: `alice.smith.4f9b2e1a`).                                                                        |
| `firstname`          | texto    | Primeiro nome.                                                                                                                |
| `lastname`           | texto    | Sobrenome.                                                                                                                    |
| `email`              | texto    | E-mail fictício único (ex.: `alice.smith.4f9b2e1a@mockmail.example.com`).                                                    |
| `cpf`                | texto    | CPF atribuído ao usuário (somente dígitos, ex.: `12345678909`). Vazio se `add_cpf=0` ou se o campo de perfil não existir.     |
| `enrolled_in_course` | booleano | `true` se o usuário foi matriculado com sucesso no curso informado. `false` (ou ausente) quando `courseid` não foi fornecido. |
| `added_to_group`     | booleano | `true` se o usuário foi adicionado com sucesso ao grupo informado. `false` (ou ausente) quando `groupid` não foi fornecido.   |

---

## Exemplos de chamada via REST

Substitua `SEU_TOKEN` pelo token gerado na etapa de instalação e `SEU_MOODLE` pela URL base da sua instalação.

### 1. Criar 10 usuários sem CPF

**GET**

```
https://SEU_MOODLE/webservice/rest/server.php
  ?wstoken=SEU_TOKEN
  &wsfunction=local_mockusers_create_mock_users
  &moodlewsrestformat=json
  &quantity=10
```

**cURL**

```bash
curl -G "https://SEU_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=SEU_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=10"
```

**Resposta esperada**

```json
[
  {
    "id": 42,
    "username": "alice.smith.4f9b2e1a",
    "firstname": "Alice",
    "lastname": "Smith",
    "email": "alice.smith.4f9b2e1a@mockmail.example.com",
    "cpf": ""
  },
  {
    "id": 43,
    "username": "bob.johnson.7c3d1fa2",
    "firstname": "Bob",
    "lastname": "Johnson",
    "email": "bob.johnson.7c3d1fa2@mockmail.example.com",
    "cpf": ""
  }
]
```

---

### 2. Criar 5 usuários com CPF (campo de perfil deve existir)

**GET**

```
https://SEU_MOODLE/webservice/rest/server.php
  ?wstoken=SEU_TOKEN
  &wsfunction=local_mockusers_create_mock_users
  &moodlewsrestformat=json
  &quantity=5
  &add_cpf=1
```

**cURL**

```bash
curl -G "https://SEU_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=SEU_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=5" \
  --data-urlencode "add_cpf=1"
```

**Resposta esperada**

```json
[
  {
    "id": 50,
    "username": "carol.williams.a1b2c3d4",
    "firstname": "Carol",
    "lastname": "Williams",
    "email": "carol.williams.a1b2c3d4@mockmail.example.com",
    "cpf": "04765893021"
  },
  {
    "id": 51,
    "username": "david.brown.e5f6a7b8",
    "firstname": "David",
    "lastname": "Brown",
    "email": "david.brown.e5f6a7b8@mockmail.example.com",
    "cpf": "93827461054"
  }
]
```

> **Observação:** se o campo de perfil configurado em `CPF_FIELD_SHORTNAME` (`.env`) não estiver cadastrado no Moodle, o campo `cpf` será retornado como string vazia e nenhum erro será lançado.

---

### 3. Chamada via POST (formato form-data)

```bash
curl -X POST "https://SEU_MOODLE/webservice/rest/server.php" \
  -d "wstoken=SEU_TOKEN" \
  -d "wsfunction=local_mockusers_create_mock_users" \
  -d "moodlewsrestformat=json" \
  -d "quantity=20" \
  -d "add_cpf=1"
```

---

### 4. Criar 3 usuários e matriculá-los em um curso

**GET**

```
https://SEU_MOODLE/webservice/rest/server.php
  ?wstoken=SEU_TOKEN
  &wsfunction=local_mockusers_create_mock_users
  &moodlewsrestformat=json
  &quantity=3
  &courseid=5
```

**cURL**

```bash
curl -G "https://SEU_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=SEU_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=3" \
  --data-urlencode "courseid=5"
```

**Resposta esperada**

```json
[
  {
    "id": 60,
    "username": "grace.miller.1a2b3c4d",
    "firstname": "Grace",
    "lastname": "Miller",
    "email": "grace.miller.1a2b3c4d@mockmail.example.com",
    "cpf": "",
    "enrolled_in_course": true
  }
]
```

> **Observação:** o curso precisa ter o método de matrícula **manual** habilitado. Caso contrário, o serviço retornará um erro informando que nenhuma instância de matrícula manual foi encontrada.

---

### 5. Criar 3 usuários com CPF e matriculá-los em um curso

```bash
curl -G "https://SEU_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=SEU_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=3" \
  --data-urlencode "add_cpf=1" \
  --data-urlencode "courseid=5"
```

---

### 6. Criar 5 usuários, matriculá-los em um curso e adicioná-los a um grupo

**cURL**

```bash
curl -G "https://SEU_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=SEU_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=5" \
  --data-urlencode "courseid=5" \
  --data-urlencode "groupid=3"
```

**Resposta esperada**

```json
[
  {
    "id": 70,
    "username": "hank.davis.2d3e4f5a",
    "firstname": "Hank",
    "lastname": "Davis",
    "email": "hank.davis.2d3e4f5a@mockmail.example.com",
    "cpf": "",
    "enrolled_in_course": true,
    "added_to_group": true
  }
]
```

> **Observação:** `groupid` só pode ser usado junto com um `courseid` válido. O grupo deve pertencer ao curso informado; caso contrário, o serviço retornará um erro de parâmetro inválido.

---

## Configuração via `.env`

O nome do campo de perfil usado para armazenar o CPF é configurável através do arquivo `.env` localizado na raiz do plugin (`local/mockusers/.env`).

### Chaves disponíveis

| Chave                 | Padrão       | Descrição                                                           |
| --------------------- | ------------ | ------------------------------------------------------------------- |
| `CPF_FIELD_SHORTNAME` | `nationalId` | Shortname do campo de perfil personalizado onde o CPF será gravado. |

### Exemplo de `.env`

```dotenv
# local_mockusers configuration
CPF_FIELD_SHORTNAME=nationalId
```

Altere o valor caso o seu site utilize um shortname diferente para o campo de CPF. Se o arquivo `.env` não existir ou a chave for omitida, o valor padrão `nationalId` será utilizado automaticamente.

> **Segurança:** o arquivo `.env` **não deve ser acessível via web**. Certifique-se de que o seu servidor (Apache/Nginx) está configurado para bloquear o acesso a arquivos que começam com `.` ou adicione o arquivo ao `.htaccess`:
>
> ```apache
> <Files ".env">
>     Require all denied
> </Files>
> ```
>
> Adicione também `.env` ao seu `.gitignore` para não versionar o arquivo.

---

## Campo de perfil para CPF

Para que a atribuição de CPF funcione, o campo de perfil personalizado precisa estar criado antes da chamada ao Web Service. O shortname deve corresponder ao valor de `CPF_FIELD_SHORTNAME` definido no `.env` (padrão: `nationalId`). Siga os passos abaixo:

1. Acesse **Administração do site → Usuários → Perfis de usuário → Criar novo campo de perfil**.
2. Escolha o tipo **Entrada de texto**.
3. Preencha:
   - **Nome curto (shortname):** o valor definido em `CPF_FIELD_SHORTNAME` no `.env` (padrão: `nationalId`)
   - **Nome:** `CPF` (ou qualquer rótulo desejado)
4. Salve o campo.

A partir desse momento, toda chamada com `add_cpf=1` irá gravar um CPF único e matematicamente válido nesse campo para cada usuário criado.

---

## Observações de segurança

- O serviço exige a capacidade `moodle/user:create`. Nunca forneça o token a usuários não autorizados.
- Os e-mails gerados usam o domínio reservado `@mockmail.example.com` (RFC 2606) — são válidos sintaticamente, mas nunca entregam mensagens reais.
- Os CPFs gerados são matematicamente válidos (algoritmo oficial da Receita Federal), mas são fictícios e não correspondem a nenhum CPF cadastrado em órgão público.
- A senha padrão atribuída a todos os usuários mock é `MockPass1!`. Recomenda-se trocar ou desabilitar essas contas após os testes.

---

## Licença

GNU General Public License v3 ou superior — veja <https://www.gnu.org/licenses/>.

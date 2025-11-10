# BeTalent - Teste Prático Back-end  

## Sobre o Projeto  

Este projeto consiste em uma **API RESTful desenvolvida em Laravel 11** que implementa um **sistema de gerenciamento de pagamentos multi-gateway**, conforme o desafio proposto pela **BeTalent Tech**.  

O sistema foi projetado com foco em **modularidade**, **segurança**, **boa arquitetura** e **facilidade de extensão**, permitindo a adição de novos gateways de forma simples.  

---

## Tecnologias Utilizadas  

- **PHP 8.3**  
- **Laravel 11**  
- **MySQL 8**  
- **Docker Compose**  
- **Queue Jobs (Redis / Database)**  
- **Eloquent ORM**  
- **Autenticação JWT**  
- **PSR-4 Service Layer Architecture**

---

## Estrutura de Pastas  

app/
├── Http/
│ ├── Controllers/
│ │ ├── AuthController.php
│ │ ├── TransactionController.php
│ │ └── ProductController.php
│ └── Middleware/
│
├── Models/
│ ├── User.php
│ ├── Client.php
│ ├── Product.php
│ ├── Transaction.php
│ └── TransactionProduct.php
│
├── Services/
│ ├── GatewayService.php
│ └── Gateways/
│ ├── Gateway1Service.php
│ ├── Gateway2Service.php
│ └── GatewayInterface.php
│
├── Jobs/
│ ├── ProcessPaymentJob.php
│ └── RetryFailedTransactionJob.php
│
└── Providers/
└── PaymentServiceProvider.php


---

## Estrutura do Banco de Dados  

| Tabela | Campos Principais |
|--------|-------------------|
| **users** | email, password, role |
| **clients** | name, email |
| **products** | name, amount |
| **transactions** | client_id, gateway_id, external_id, status, amount, card_last_numbers |
| **transaction_products** | transaction_id, product_id, quantity |
| **gateways** | name, is_active, priority |

---

## Instalação e Execução  

### Pré-requisitos  
- Docker e Docker Compose instalados  
- PHP 8.3+ (caso rode localmente)
- Laravel 12.0+ (caso rode localmente)

---

### Instalação  

```bash
git clone https://github.com/BrenoMatheus/payment-gateway-api.git
cd multi-gateway-payment-api
cp .env.example .env
```

Configure o .env conforme seu ambiente:

```bash
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=betalent
DB_USERNAME=root
DB_PASSWORD=root
```

## Subir o ambiente com Docker

```bash
docker-compose up -d
```

### Rodar migrations e seeders
```bash
php artisan migrate
php artisan db:seed
```

Isso criará usuários padrão e os gateways.

### Rodar gateway de pagamento
```bash
docker run -p 3001:3001 -p 3002:3002 -e REMOVE_AUTH='true' matheusprotzen/gateways-mock
```

### Rodar works 
```bash
php artisan queue:work
```

---

---

- * Na pasta /insomnia esta o arquivo para teste de rotas. 

---

## Autenticação

A autenticação é baseada em token JWT, obtido via:

POST /login
```bash
{
  "email": "admin@email.com",
  "password": "123456"
}
```
Retorno:
```bash
{
  "token": "seu_token_aqui"
}
```
Utilize o token como Bearer Token nas demais rotas privadas.

---
## Rotas da API
### Públicas

| Método | Rota            | Descrição                                                             |
| ------ | --------------- | --------------------------------------------------------------------- |
| `POST` | `/login`        | Autenticação e geração de token                                       |
| `POST` | `/transactions` | Realiza uma compra informando o produto e tenta cobrança nos gateways |

### Privadas (com autenticação)

| Método  | Rota                        | Descrição                            | Permissões              |
| ------- | --------------------------- | ------------------------------------ | ----------------------- |
| `GET`   | `/gateways`                 | Lista gateways e prioridades         | ADMIN                   |
| `PATCH` | `/gateways/{id}/toggle`     | Ativa ou desativa gateway            | ADMIN                   |
| `PATCH` | `/gateways/{id}/priority`   | Altera prioridade do gateway         | ADMIN                   |
| `CRUD`  | `/users`                    | Gerencia usuários                    | ADMIN, MANAGER          |
| `CRUD`  | `/products`                 | Gerencia produtos                    | ADMIN, MANAGER, FINANCE |
| `GET`   | `/clients`                  | Lista todos os clientes              | MANAGER, ADMIN          |
| `GET`   | `/clients/{id}`             | Detalha cliente e todas suas compras | ADMIN, MANAGER          |
| `GET`   | `/transactions`             | Lista todas as compras               | ADMIN, MANAGER          |
| `GET`   | `/transactions/{id}`        | Detalhe de uma compra                | ADMIN, MANAGER          |
| `POST`  | `/transactions/{id}/refund` | Realiza reembolso junto ao gateway   | FINANCE, ADMIN          |

---

## Reembolso (Chargeback)

O reembolso foi implementado de forma desacoplada e modular, utilizando o GatewayService para determinar automaticamente qual serviço de gateway utilizar com base no gateway_id.

### Gateway 1

POST http://localhost:3001/transactions/:id/charge_back

### Gateway 2

POST http://localhost:3002/transacoes/reembolso

{
  "id": "uuid-da-transacao"
}

---

## Fila de Processamento

Ao realizar uma compra, é disparado o job ProcessPaymentJob, responsável por:

- * Tentar cobrança via Gateway 1

- * Caso falhe, tentar Gateway 2

- * Se ambos falharem, registrar o erro e manter o job na fila para reprocessamento 

Comandos úteis:

```bash
php artisan queue:work
php artisan queue:retry all
```

Esses comando mantém os works rodando.

---

## Adicionando um Novo Gateway

### Para adicionar um novo gateway:

- * Criar uma classe em App\Services\Gateways\GatewayXService.php implementando a interface GatewayInterface.

- * Registrar o serviço no PaymentServiceProvider.

- * Adicionar o novo gateway na tabela gateways com priority e is_active = true.

- * O sistema passa a reconhecê-lo automaticamente.

---

## Testes

Os testes unitários (TDD) ainda não foram implementados.
A estrutura já está preparada com PHPUnit, permitindo facilmente adicionar testes:

```bash
php artisan test
```

---

## Roles e Permissões

| Role        | Permissões                                     |
| ----------- | ---------------------------------------------- |
| **ADMIN**   | Acesso total                                   |
| **MANAGER** | Gerencia usuários e produtos                   |
| **FINANCE** | Gerencia produtos e realiza reembolsos         |
| **USER**    | Pode criar compras e visualizar dados próprios |

## Considerações

- * Projeto estruturado com arquitetura limpa e baixo acoplamento.

- * O GatewayService centraliza as integrações externas, mantendo a aplicação desacoplada.

- * O PaymentServiceProvider registra gateways de forma dinâmica.

- * Fila de processamento implementada para garantir resiliência e escalabilidade.

O teste foi desenvolvido de nivel 2, porém tomei como desafio desenvolver funcionalidades de nível 3.

## Pendências

Implementar testes unitários (TDD).

Criar mocks automatizados para testes locais sem dependência externa.
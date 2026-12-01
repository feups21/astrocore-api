# 🌌 AstroCore Engine

**AstroCore** é um motor astronômico e astrológico completo desenvolvido nativamente em **PHP 8**, projetado para cálculo de Mapas Natais, Posições Planetárias, Aspectos Astrológicos, Ângulos (Ascendente/Meio do Céu) e Horas Planetárias via API RESTful.

Diferente da maioria das soluções que utilizam *wrappers* para a biblioteca em C *Swiss Ephemeris* (`swetest`), o **AstroCore** foi construído implementando as **equações matemáticas e polinomiais diretamente no código nativo**, garantindo total independência de dependências nativas de SO, alta velocidade de execução e legibilidade do algoritmo.

---

## 💡 Filosofia e Motor Astronômico

O núcleo do AstroCore realiza cálculos de mecânica celeste baseados em **elementos Keplerianos e séries polinomiais aproximadas**:

- **Cálculo de Longitude Eclíptica:** Determinação de anomalias médias, excentricidades e equações do centro para os astros (Sol a Saturno, além de corpos transnetunianos ajustados).
- **Tempo Sideral Local (LST):** Conversão de coordenadas geográficas (Latitude/Longitude) e horário UTC em Ângulo Horário Local para determinar os ângulos fundamentais do mapa: **Ascendente (ASC)** e **Meio do Céu (MC)**.
- **Resolução Temporal UTC Dinâmica:** Normalização de fuso horário por coordenadas e formato IANA com tratamento automático de horário de verão.

> ⚠️ **Precisão e Limitações Astronômicas:**
> Como o AstroCore utiliza fórmulas polinomiais puras em PHP (sem interpolação de tabelas efemérides massivas como DE405/DE431 da NASA):
> - **Margem de erro:** A precisão fica na casa de minutos de arco (suficiente para interpretações astrológicas e representações gráficas).
> - **Escopo de Corpos:** Focado nos astros clássicos e principais. Corpos menores de órbita altamente caótica (como Quíron e Lilith) ou posições com precisão de frações de segundo de arco não estão no escopo deste motor artesanal.

---

## 🛠️ Funcionalidades da API

- 🔐 **Autenticação JWT:** Registro e login de usuários com hash seguro de senha (`bcrypt`) e tokens JWT.
- 🗺️ **Gestão de Mapas Natais:**
  - `POST /api/v1/maps`: Criação e gravação em lote (com transação MySQL) de cabeçalhos e 10 posições planetárias.
  - `GET /api/v1/maps`: Listagem otimizada dos mapas do usuário (2-query batching para evitar N+1).
  - `GET /api/v1/maps/{id}`: Detalhe completo do mapa contendo posições planetárias e **aspectos calculados on-the-fly**.
- 📐 **Calculador de Aspectos Astrológicos (`AspectCalculator`):**
  - Identificação de **Conjunção (0°)**, **Sextil (60°)**, **Quadratura (90°)**, **Trígono (120°)** e **Oposição (180°)** com orbes customizáveis por aspecto.
- ⏳ **API de Horas Planetárias:**
  - Cálculo de horas diurnas e noturnas com atribuição de regências astronômicas tradicionais baseadas no nascer e pôr do Sol do dia.
- 🌌 **Céu em Tempo Real (`SkyChart`):**
  - Retorno imediato das posições planetárias e aspectos do céu no momento atual ou data específica.

---

## 📡 Documentação dos Endpoints

### 1. Autenticação (`/api/v1/auth`)
| Método | Endpoint | Descrição | Autenticação |
| :--- | :--- | :--- | :---: |
| `POST` | `/api/v1/auth/register` | Cadastra um novo usuário no sistema | Não |
| `POST` | `/api/v1/auth/login` | Realiza autenticação e retorna Token JWT | Não |

### 2. Mapas Natais (`/api/v1/maps`)
| Método | Endpoint | Descrição | Autenticação |
| :--- | :--- | :--- | :---: |
| `POST` | `/api/v1/maps` | Cadastra um novo mapa natal calculando astros e ângulos | **Bearer JWT** |
| `GET` | `/api/v1/maps` | Lista todos os mapas do usuário autenticado | **Bearer JWT** |
| `GET` | `/api/v1/maps/{id}` | Retorna detalhes de um mapa, incluindo posições e aspectos | **Bearer JWT** |

### 3. Posições e Trânsitos
| Método | Endpoint | Descrição | Autenticação |
| :--- | :--- | :--- | :---: |
| `GET` | `/api/v1/sky-chart` | Posição dos astros e aspectos no momento atual (ou data via query params) | **Bearer JWT** |
| `GET` | `/api/v1/planetary-hours` | Tabela de horas planetárias e regência atual para uma localização | **Bearer JWT** |

---

## 🏗️ Arquitetura do Projeto

O projeto segue princípios de **Clean Code**, **Domain-Driven Design (parcial)** e **Design Patterns (Repository, Service, Strategy)**:

app/
├── Controllers/         # Endpoints REST e formatação de respostas JSON
├── Core/                # Motor astronômico puro (SkyPosition, HouseCalculator, AspectCalculator, etc.)
├── Middleware/         # Validação de Tokens JWT
├── Repositories/       # Camada de persistência (PDO com Prepared Statements e Transações)
├── Services/           # Regras de negócio da aplicação (MapService, AuthService)
└── Infrastructure/     # Utilitários de Banco de Dados e Criptografia

---

## 🚀 Como Executar o Projeto

Pré-requisitos

- PHP >= 8.1
- MySQL ou MariaDB
- Composer

Passo a Passo

1. Clonar o repositório:
    git clone https://github.com/your-username/astrocore-api.git
    cd astrocore-api

2. Instalar dependências:
    composer install

3. Configurar variáveis de ambiente:
    Crie um arquivo .env na raiz do projeto com as credenciais do banco de dados e chave JWT:

        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_NAME=astrocore
        DB_USER=root
        DB_PASS=suasenha

        JWT_SECRET=sua_chave_secreta_aqui

4. Executar o Schema do Banco:
    Importe a estrutura de tabelas do arquivo schema.sql no seu banco de dados MySQL.

5. Iniciar o servidor embutido do PHP:
    php -S localhost:8000 -t public

A API estará disponível em http://localhost:8000/api/v1/

---
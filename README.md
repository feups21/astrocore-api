# 🌌 AstroCore Engine

**AstroCore** is a native **PHP 8** astronomical and astrological engine designed to compute Natal Maps, Planetary Positions, Astrological Aspects, Angle Calculations (Ascendant / Midheaven), and Planetary Hours via a RESTful API.

Unlike most solutions that rely on wrappers for the C-based *Swiss Ephemeris* (`swetest`), **AstroCore** was built from the ground up by implementing **mathematical and polynomial equations directly in pure PHP**, ensuring total independence from native OS binaries, lightweight execution, and clean algorithm readability.

---

## 💡 Engine Philosophy & Astronomical Principles

The core of AstroCore executes celestial mechanics calculations based on **Keplerian elements and series-based polynomial approximations**:

- **Ecliptic Longitude Computation:** Calculates mean anomalies, eccentricities, and equations of center for classical celestial bodies (Sun through Saturn, plus adjusted trans-Saturnian bodies).
- **Local Sidereal Time (LST):** Converts geographical coordinates (Latitude/Longitude) and UTC timestamp into Local Hour Angle to derive fundamental chart angles: **Ascendant (ASC)** and **Midheaven (MC)**.
- **Dynamic UTC Resolution:** Automatically resolves timezones from coordinates and IANA identifiers, accurately handling Daylight Saving Time offsets.

> ⚠️ **Accuracy & Limitations:**
> Since AstroCore uses native polynomial formulas in pure PHP (without massive NASA DE405/DE431 ephemeris lookup tables):
> - **Precision Margin:** Position accuracy is within minutes of arc (ideal for astrological interpretation and chart rendering).
> - **Scope of Bodies:** Focused on primary classical and modern planets. Minor bodies with chaotic orbits (such as Chiron or Lilith) or sub-second arc accuracy are deliberately outside the scope of this custom-built engine.

---

## 🛠️ Key Features

- 🔐 **JWT Authentication:** User registration and login using secure password hashing (`bcrypt`) and JWT token emission.
- 🗺️ **Natal Map Management:**
  - `POST /api/v1/maps`: Batched creation (via MySQL transaction) of map headers and 10 planetary positions.
  - `GET /api/v1/maps`: Optimized user map listing using 2-query batching to eliminate N+1 overhead.
  - `GET /api/v1/maps/{id}`: Full map detail endpoint returning positions and **on-the-fly computed aspects**.
- 📐 **Astrological Aspect Engine (`AspectCalculator`):**
  - Detects **Conjunction (0°)**, **Sextile (60°)**, **Square (90°)**, **Trine (120°)**, and **Opposition (180°)** with configurable orb tolerances.
- ⏳ **Planetary Hours API:**
  - Calculates diurnal and nocturnal planetary hours with traditional planetary rulers based on local sunrise/sunset times.
- 🌌 **Real-Time Sky Chart (`SkyChart`):**
  - Immediate computation of planetary positions and transit aspects for the current moment or any custom timestamp.

---

## 📡 API Endpoints Summary

### 1. Authentication (`/api/v1/auth`)
| Method | Endpoint | Description | Auth Required |
| :--- | :--- | :--- | :---: |
| `POST` | `/api/v1/auth/register` | Register a new user | No |
| `POST` | `/api/v1/auth/login` | Authenticate user and receive JWT Bearer Token | No |

### 2. Natal Maps (`/api/v1/maps`)
| Method | Endpoint | Description | Auth Required |
| :--- | :--- | :--- | :---: |
| `POST` | `/api/v1/maps` | Generate and save a new natal map | **Bearer JWT** |
| `GET` | `/api/v1/maps` | List all natal maps belonging to the user | **Bearer JWT** |
| `GET` | `/api/v1/maps/{id}` | Retrieve map details, positions, and aspects | **Bearer JWT** |

### 3. Sky Positions & Planetary Hours
| Method | Endpoint | Description | Auth Required |
| :--- | :--- | :--- | :---: |
| `GET` | `/api/v1/sky-chart` | Current or specific date planetary positions & aspects | **Bearer JWT** |
| `GET` | `/api/v1/planetary-hours` | Planetary hour breakdown and current planetary ruler | **Bearer JWT** |

---

## 🏗️ Architecture & Project Structure

The project adheres to **Clean Code** standards, **Domain-Driven Design (lightweight)**, and key design patterns (Repository, Service, Strategy):

app/
├── Controllers/         # REST API Controllers & JSON response formatting
├── Core/                # Pure astronomical engine (SkyPosition, HouseCalculator, AspectCalculator)
├── Middleware/          # JWT authentication enforcement
├── Repositories/        # Data persistence layer (PDO Prepared Statements & Transactions)
├── Services/            # Business logic orchestration (MapService, AuthService)
└── Infrastructure/      # Database driver and Cryptography helpers

---

## 🚀 Getting Started

Prerequisites

- PHP >= 8.1
- MySQL or MariaDB
- Composer

Installation & Setup

1. Clone the repository:
    git clone https://github.com/your-username/astrocore-api.git
    cd astrocore-api

2. Install dependencies:
    composer install

3. Configure Environment Variables:
    Create a .env file in the project root:

        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_NAME=astrocore
        DB_USER=root
        DB_PASS=your_password

        JWT_SECRET=your_jwt_secret_key_here

4. Import Database Schema:
    Run the schema.sql file in your MySQL instance to build the required tables.

5. Start PHP Built-in Server:
    php -S localhost:8000 -t public

The API will be available at http://localhost:8000/api/v1/

---
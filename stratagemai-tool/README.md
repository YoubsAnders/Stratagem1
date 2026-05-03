# StratagemAI Tool

StratagemAI Tool is a comprehensive platform for competitive intelligence, strategic analysis, and automated web data collection. It combines a robust Laravel-based web application with advanced Python-powered crawlers and analytics to help organizations monitor competitors, track market trends, and extract actionable insights from diverse online sources.

## Key Features & Insights

- **Category & Keyword Management:**
  - Create, edit, and organize categories, keywords, and competitors for targeted monitoring.
  - Assign colors, icons, and metadata for visual clarity and reporting.
  - Bulk import/export for rapid onboarding and migration.

- **Automated Web Crawling:**
  - Distributed Python crawlers run in parallel, supporting high-throughput data extraction.
  - Configurable crawling intervals, batch sizes, and source-specific settings.
  - Supports crawling of news sites, APIs, RSS feeds, and social media platforms.
  - Duplicate prevention, anti-ban logic, and error resilience for robust operations.

- **Semantic Analysis & NLP:**
  - Entity extraction, sentiment analysis, keyword relevance scoring, and topic tagging.
  - Uses spaCy, transformers, and custom pipelines for multilingual and domain-specific analysis.
  - AI-powered summarization and trend detection for large datasets.

- **Admin Dashboard & User Management:**
  - Livewire-powered UI for real-time updates and seamless interactivity.
  - Role-based access control (RBAC) for granular permissions and workflow management.
  - Health monitoring, system statistics, and activity logs for operational transparency.

- **Data Visualization & Reporting:**
  - Interactive dashboards with charts, tables, and filters for deep data exploration.
  - Export captured data and reports in multiple formats (CSV, Excel, PDF).
  - AI-generated summaries and executive reports for decision-makers.

- **Alerts & Notifications:**
  - Customizable alert conditions based on keywords, competitors, sentiment, or trends.
  - Multi-channel notifications (email, in-app, webhook) for timely updates.
  - Alert logs and confirmation modals for auditability.

- **API Integration & Extensibility:**
  - Secure RESTful API endpoints for integration with external systems and custom crawlers.
  - Modular architecture allows for easy addition of new data sources and analytics modules.

- **Multilingual & Localization:**
  - Full support for English and French, with translation files for all UI and system messages.
  - Date, time, and number formatting adapted to locale.

- **Dockerized & Scalable Architecture:**
  - All major components (web app, crawlers, Redis, DB) run in isolated containers.
  - Easy horizontal scaling for high-volume data collection and analysis.
  - Automated health checks, logging, and recovery for production reliability.

- **Security & Compliance:**
  - Secure authentication, encrypted API tokens, and permission checks throughout.
  - Audit trails for user actions and data changes.
  - GDPR-ready data management and retention policies.

## Technologies Used

- **Backend:** Laravel (PHP), Livewire, Redis, MySQL/PostgreSQL
- **Frontend:** Blade, Bootstrap, Livewire, Alpine.js
- **Crawlers & Analytics:** Python 3.12, asyncio, spaCy, transformers, Playwright (optional JS rendering)
- **Infrastructure:** Docker, Docker Compose, Supervisor, Nginx
- **Other:** Composer, npm, GitHub Actions CI/CD

## How It Works

1. **Admin configures categories, keywords, competitors, and sources via the web UI.**
2. **Crawlers run in parallel (via Docker) to fetch and process data from configured sources.**
3. **Extracted data is analyzed, filtered, and submitted to the Laravel API.**
4. **Admins and analysts review, search, and visualize results in the dashboard.**
5. **Alerts and summaries are generated based on custom conditions and AI models.**

## Use Cases

- Competitive monitoring and benchmarking
- Market trend analysis
- Automated news and social media tracking
- AI-powered summarization and reporting
- Strategic decision support for business, research, or policy

## Getting Started

1. **Clone the repository:**
   ```sh
   git clone https://github.com/Escarter/stratagemai-tool.git
   ```
2. **Install dependencies:**
   ```sh
   composer install
   npm install
   ```
3. **Configure environment:**
   - Copy `.env.example` to `.env` and set your database, Redis, and API keys.
4. **Run migrations and seeders:**
   ```sh
   php artisan migrate --seed
   ```
5. **Build and start Docker services:**
   ```sh
   docker compose up -d --build
   ```
6. **Access the web UI:**
   - Visit `http://localhost:8080` (or your configured port)

## Contributing

We welcome contributions! Please submit issues, feature requests, or pull requests via GitHub. See the [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines.

## License & Usage

StratagemAI Tool is proprietary software. All rights reserved. Usage, distribution, and modification are subject to the terms and conditions set by the StratagemAI team. Contact the maintainers for licensing or partnership inquiries.

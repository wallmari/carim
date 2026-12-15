# CARIM - Customer Relationship Management System

CARIM is a comprehensive customer relationship management system built with Laravel and FilamentPHP. This application provides a powerful platform for managing customer relationships, contacts, and communication.

## About CARIM

CARIM (Customer Relationship Management) is designed to streamline customer management processes and enhance business productivity. Built on top of Laravel's robust framework and enhanced with FilamentPHP's elegant admin interface, CARIM offers:

- Intuitive administrative dashboard for managing customer data
- Comprehensive contact and client management capabilities
- User role-based access control
- Secure email integration through IMAP

## Key Features

- **FilamentPHP Admin Interface**: Beautiful and responsive admin panel for managing application data
- **Client Management**: Complete client and company management capabilities
- **Contact Management**: Manage detailed contact information for customers
- **Identity Management**: Handle user identities and authentication
- **Email Integration**: Secure email handling via Webklex PHP IMAP package
- **User Management**: Role-based access control with Laravel's built-in authentication

## Getting Started

### Prerequisites

- PHP 8.3 or higher
- Composer
- Node.js and NPM
- MySQL or PostgreSQL database

### Installation

1. Clone the repository:
```bash
git clone <repository-url>
```

2. Install PHP dependencies:
```bash
composer install
```

3. Install JavaScript dependencies:
```bash
npm install
```

4. Copy the environment file and generate application key:
```bash
cp .env.example .env
php artisan key:generate
```

5. Configure your database connection in `.env` file

6. Run migrations and seeders:
```bash
php artisan migrate --seed
```

7. Build the frontend assets:
```bash
npm run build
```

8. Start the development server:
```bash
php artisan serve
```

## Configuration

CARIM uses Laravel's standard configuration system. All configuration files are located in the `config/` directory. Key configuration includes:

- Database settings in `config/database.php`
- Application settings in `config/app.php`
- Filament configuration in `config/filament.php`

## Development

### Code Style

This project follows Laravel's coding standards and uses Pint for code formatting. Run the following command to format your code:

```bash
vendor/bin/pint
```

### Testing

Unit and feature tests are located in the `tests/` directory. Run tests using:

```bash
php artisan test
```

## Contributing

We welcome contributions to CARIM! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## License

This project is open-sourced software licensed under the [MIT license](LICENSE).
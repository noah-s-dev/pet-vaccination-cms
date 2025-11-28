# Pet Vaccination Log CMS

A comprehensive web-based Content Management System designed to help pet owners and veterinarians track and manage pet vaccination records, schedules, and reminders.

## 🚀 Project Overview

The Pet Vaccination Log CMS is a robust, user-friendly system that streamlines the management of pet health records. It provides a centralized platform for tracking vaccinations, managing pet information, and ensuring timely health maintenance through automated reminders.

This system is particularly valuable for:
- **Pet Owners**: Keep track of multiple pets' vaccination schedules
- **Veterinarians**: Manage client pet records and vaccination histories
- **Pet Care Facilities**: Maintain organized health records for all animals under care

## ✨ Key Features

### Core Functionality
- **Pet Management**: Add, edit, and manage comprehensive pet profiles
- **Vaccination Tracking**: Record and monitor vaccination history with due dates
- **Smart Reminders**: Automated notifications for upcoming and overdue vaccinations
- **User Management**: Secure authentication and role-based access control
- **Responsive Design**: Mobile-friendly interface for on-the-go access

### Advanced Features
- **Multi-Species Support**: Accommodates dogs, cats, rabbits, and other pets
- **Vaccine Type Management**: Comprehensive database of vaccine types and schedules
- **Reporting & Analytics**: Dashboard with health statistics and overview
- **Data Export**: Backup and export capabilities for pet records
- **Search & Filter**: Quick access to specific pet or vaccination information

## 👥 User Roles

### Pet Owner
- Manage personal pet profiles
- View vaccination schedules and history
- Receive vaccination reminders
- Update pet information
- Access personal dashboard

### Veterinarian
- Manage client pet records
- Record vaccination administrations
- View comprehensive pet health histories
- Access professional dashboard
- Manage vaccine type database

### Administrator
- Full system access and control
- User management and role assignment
- System configuration and maintenance
- Database management and backups

## 🏗️ Project Structure

```
pet-vaccination-cms/
├── assets/                 # CSS, JavaScript, and image files
├── config/                 # Configuration files
│   └── database.php       # Database connection settings
├── includes/               # Core PHP classes and functions
│   ├── Database.php       # Database connection class
│   ├── Auth.php           # Authentication class
│   ├── Pet.php            # Pet management class
│   ├── Vaccination.php    # Vaccination management class
│   └── Reminder.php       # Reminder system class
├── sql/                    # Database schema and sample data
│   ├── database.sql       # Database structure
│   └── sample_data.sql    # Sample data for testing
├── templates/              # HTML templates and views
│   ├── header.php         # Common header
│   ├── footer.php         # Common footer
│   ├── dashboard.php      # Main dashboard
│   ├── pets.php           # Pet management interface
│   ├── vaccinations.php   # Vaccination records interface
│   ├── reminders.php      # Reminder management interface
│   ├── profile.php        # User profile management
│   ├── login.php          # Login form
│   └── register.php       # Registration form
├── index.php              # Main application entry point
├── README.md              # This file
└── SETUP.md               # Detailed setup instructions
```

## 🛠️ Technologies Used

### Backend
- **PHP 7.4+**: Core application logic and server-side processing
- **MySQL 5.7+**: Relational database for data storage
- **PDO**: Secure database connections and prepared statements

### Frontend
- **HTML5**: Semantic markup and structure
- **CSS3**: Styling and responsive design
- **Bootstrap 4**: UI framework for responsive layouts
- **JavaScript (ES6+)**: Client-side interactivity and AJAX requests
- **Font Awesome**: Icon library for enhanced user interface

### Security & Performance
- **bcrypt**: Secure password hashing
- **Session Management**: Secure user authentication
- **SQL Injection Prevention**: Prepared statements and parameterized queries
- **XSS Protection**: Input sanitization and output encoding

## ⚙️ Setup Instructions

### Prerequisites
- Web server (Apache/Nginx) with PHP 7.4+
- MySQL 5.7+ or MariaDB 10.2+
- PHP extensions: PDO, PDO_MySQL, mbstring

### Installation Steps

1. **Clone or Download the Project**
   ```bash
   git clone https://github.com/noah-s-dev/pet-vaccination-cms.git
   cd pet-vaccination-cms
   ```

2. **Configure Database**
   - Create a new MySQL database
   - Update `config/database.php` with your database credentials
   - Import the database schema: `sql/database.sql`

3. **Set Up Web Server**
   - Place the project folder in your web server directory (e.g., `htdocs`, `www`, or `public_html`)
   - If using XAMPP/WAMP/MAMP, place the project folder in the appropriate directory
   - Ensure proper file permissions (755 for directories, 644 for files)
   - **Important**: The application uses relative paths and works with standard HTTP port (80), not port 8080

4. **Import Sample Data (Optional)**
   ```bash
   mysql -u username -p database_name < sql/sample_data.sql
   ```

5. **Access the Application**
   - Navigate to: `http://localhost/pet-vaccination-cms` (or your project folder name)
   - If installed in web root: `http://localhost/`
   - Register a new account or use sample credentials
   - Default sample user: `john_doe` / `password123`

### Configuration Options
- Modify `config/database.php` for database settings
- The application automatically detects the base path for subdirectory installations
- All redirects use relative paths to work correctly with `http://localhost/project_name`
- Customize templates in the `templates/` directory

### Troubleshooting

**Issue: Application redirects to wrong URL (e.g., localhost:8080)**
- Ensure your web server is configured to use port 80 (standard HTTP port)
- Check your web server configuration (Apache/Nginx) for any port redirects
- Clear browser cache and cookies
- Verify the project is accessed via `http://localhost/project_name` 

**Issue: Redirects not working in subdirectory**
- The application automatically handles subdirectory installations
- Ensure all files are in the correct directory structure
- Check that `config/database.php` is properly included

## 📖 Usage

### Getting Started
1. **User Registration**: Create a new account or log in with existing credentials
2. **Add Pets**: Register your pets with basic information and photos
3. **Record Vaccinations**: Add vaccination records with dates and next due dates
4. **Set Reminders**: Configure automatic reminders for upcoming vaccinations
5. **Monitor Health**: Use the dashboard to track overall pet health status

### Daily Operations
- **Dashboard**: Quick overview of pets, vaccinations, and reminders
- **Pet Management**: Update pet information, add new pets, or remove old records
- **Vaccination Records**: Add new vaccinations, view history, and track due dates
- **Reminders**: Check upcoming vaccinations and mark completed ones
- **Profile Management**: Update personal information and account settings

### Best Practices
- Keep pet information current and accurate
- Record vaccinations immediately after administration
- Set up reminders 30 days before due dates
- Regularly backup your data
- Use strong, unique passwords for accounts

## 🎯 Intended Use

### Primary Applications
- **Individual Pet Owners**: Manage personal pet health records
- **Multi-Pet Households**: Coordinate care for multiple animals
- **Veterinary Clinics**: Maintain organized client records
- **Pet Care Facilities**: Track health maintenance for boarding animals
- **Animal Shelters**: Manage vaccination schedules for adoptable pets

### Educational & Training
- **Veterinary Students**: Learn about vaccination protocols and record-keeping
- **Pet Care Professionals**: Training tool for health management practices
- **Pet Owners**: Educational resource for understanding vaccination schedules

### Business & Commercial
- **Pet Service Businesses**: Professional health record management
- **Breeders**: Track health records for breeding programs
- **Pet Insurance**: Documentation for claims and coverage

## 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).
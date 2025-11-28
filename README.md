# 📅 Content Calendar CMS

A comprehensive Content Management System designed for scheduling, organizing, and managing digital content with an intuitive calendar interface.

## 🚀 Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Framework**: Bootstrap 5.3.0
- **Icons**: Font Awesome 6.4.0
- **Security**: Bcrypt password hashing, CSRF protection, Session management
- **Server**: Apache/Nginx (XAMPP/WAMP compatible)

## 📋 Project Overview

Content Calendar CMS is a web-based application that enables content creators, marketers, and administrators to efficiently manage digital content across multiple platforms. The system provides a centralized hub for content planning, scheduling, and collaboration with an intuitive calendar interface that makes content management simple and effective.

## ✨ Key Features

- **📅 Interactive Calendar View**: Visual calendar interface for content scheduling
- **📝 Content Management**: Create, edit, view, and delete content entries
- **👥 User Management**: Secure user registration and authentication system
- **🔐 Role-Based Access Control**: Different permission levels for users and administrators
- **📊 Content Status Tracking**: Monitor content through various stages (draft, scheduled, published)
- **🎨 Content Type Categorization**: Organize content by type and category
- **📱 Responsive Design**: Mobile-friendly interface that works on all devices
- **🔍 Advanced Search**: Find content quickly with search and filter capabilities
- **📈 Dashboard Analytics**: Overview of content performance and scheduling

## 👤 User Roles

### **Regular User**
- View calendar and content
- Create and edit personal content
- Manage own content entries
- Basic content scheduling

### **Administrator**
- All regular user permissions
- Manage all users and content
- System configuration access
- Content type and category management
- User role management

## 🏗️ Project Structure

```
content-calendar/
├── 📁 assets/
│   ├── 📁 css/
│   │   └── style.css          # Custom styles and themes
│   ├── 📁 js/
│   │   └── app.js            # Main JavaScript functionality
│   └── 📁 images/            # Application images and icons
├── 📁 config/
│   ├── database.php          # Database connection configuration
│   └── security.php          # Security settings and functions
├── 📁 includes/
│   ├── header.php            # Common header template
│   ├── footer.php            # Common footer template
│   └── functions.php         # Utility functions
├── 📄 index.php              # Main dashboard page
├── 📄 calendar.php           # Calendar view interface
├── 📄 content.php            # Content listing and management
├── 📄 add-content.php        # Content creation form
├── 📄 edit-content.php       # Content editing interface
├── 📄 view-content.php       # Content detail view
├── 📄 delete-content.php     # Content deletion handler
├── 📄 login.php              # User authentication
├── 📄 register.php           # User registration
├── 📄 logout.php             # Session termination
├── 📄 database_setup.sql     # Database schema and initial data
└── 📄 README.md              # This documentation file
```

## 🛠️ Setup Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/MAMP (recommended for development)

### Installation Steps

1. **Clone or Download the Project**
   ```bash
   # If using Git
   git clone https://github.com/noah-s-dev/content-calendar.git
   cd content-calendar
   
   # Or download and extract to your web server directory
   ```

2. **Set Up Database**
   - Create a new MySQL database
   - Import `database_setup.sql` to create tables and initial data
   - Update database credentials in `config/database.php`

3. **Configure Web Server**
   - Place project files in your web server's document root
   - Ensure PHP has write permissions for session management
   - Configure URL rewriting if needed

4. **Configure Base URL (Optional)**
   - The application auto-detects the base URL from server variables
   - If you need to set a specific base URL, edit `config/config.php`
   - Set `BASE_URL` constant to your project URL (e.g., `'http://localhost/content-calendar'`)
   - Leave empty to auto-detect (recommended)
   - **Note**: The application automatically removes port numbers (80, 443, 8080) from URLs

5. **Access the Application**
   - Navigate to your project URL in a web browser
   - Example: `http://localhost/content-calendar` or `http://localhost/project_name`
   - Default admin credentials: `admin` / `admin123`
   - **Important**: Change default password after first login

### Configuration Files

- **`config/config.php`**: Base URL configuration and application settings
- **`config/database.php`**: Database connection settings
- **`config/security.php`**: Security configurations and session settings

**Base URL Configuration:**
- The application automatically detects the base URL from server variables
- Port numbers (80, 443, 8080) are automatically removed to ensure clean URLs
- To manually set the base URL, edit `BASE_URL` in `config/config.php`
- Example: `define('BASE_URL', 'http://localhost/content-calendar');`

## 📖 Usage

### Getting Started
1. **Login**: Use your credentials to access the system
2. **Dashboard**: View overview of content and upcoming schedules
3. **Calendar**: Navigate through months to view scheduled content
4. **Content Management**: Create, edit, and organize your content

### Content Workflow
1. **Create**: Use the "Add Content" form to create new entries
2. **Schedule**: Set publish dates and times for content
3. **Review**: Monitor content status and make adjustments
4. **Publish**: Content automatically publishes based on schedule

### Calendar Navigation
- **Month View**: See all content for a specific month
- **Day View**: Detailed view of content for specific dates
- **Quick Add**: Add content directly from calendar interface

## 🎯 Intended Use

Content Calendar CMS is designed for:

- **Content Creators**: Bloggers, writers, and digital marketers
- **Marketing Teams**: Coordinating content campaigns and schedules
- **Small to Medium Businesses**: Managing digital presence and content
- **Educational Institutions**: Organizing educational content and materials
- **Non-Profit Organizations**: Managing communication and outreach content
- **Personal Use**: Individual content planning and organization

### Use Cases
- **Blog Management**: Schedule blog posts and articles
- **Social Media**: Plan and schedule social media content
- **Email Marketing**: Coordinate email campaigns and newsletters
- **Content Marketing**: Manage content calendars for campaigns
- **Event Planning**: Schedule and organize event-related content
- **Product Launches**: Coordinate content for product releases

## 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---
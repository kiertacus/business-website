# ⚙️ MySQL Setup Guide for CarDealMax

## 🚀 Quick Start - Windows

### Option 1: Using XAMPP (Easiest)

1. **Download XAMPP** from https://www.apachefriends.org/
2. **Install** it to your system
3. **Open XAMPP Control Panel**
4. **Click "Start"** next to Apache and MySQL
5. **Access**: http://localhost/business/

### Option 2: Using WampServer

1. **Download WampServer** from https://www.wampserver.com/
2. **Install** it
3. **Open WampServer** 
4. **Start all services** (green icon in system tray)
5. **Access**: http://localhost/business/

### Option 3: Direct MySQL Installation

1. **Download MySQL** from https://dev.mysql.com/downloads/mysql/
2. **Install** and configure
3. **Start MySQL Service**:
   - Press `Win + R`
   - Type `services.msc`
   - Find "MySQL80" (or your version)
   - Right-click → Start

### Option 4: Using Command Line (PowerShell as Admin)

If MySQL is installed:
```powershell
net start MySQL80
```

Replace `MySQL80` with your MySQL service name if different.

## ✅ Verify MySQL is Running

Open command prompt and run:
```
mysql -u root -p
```

If you see a prompt asking for password, MySQL is running! Type `exit` to quit.

## 🔧 If You Don't Have MySQL Installed

The application requires MySQL. Choose one of the options above to install it.

**Common MySQL Service Names:**
- MySQL80 (MySQL 8.0)
- MySQL57 (MySQL 5.7)
- MySQL (MySQL Community Server)

---

**After MySQL is running, your app will work perfectly!** ✨

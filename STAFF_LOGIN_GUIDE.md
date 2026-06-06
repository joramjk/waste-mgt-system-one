# Staff Login Guide

## How Staff Members Can Access Their Dashboard

### Step 1: Register as Staff
1. Go to the registration page: `register.php`
2. Fill in your details:
   - Full Name
   - Email Address
   - Password
   - Phone Number
   - Address
3. **Important**: Select **"Staff"** as your role
4. Accept terms and click "Create Account"

### Step 2: Login
1. Go to the login page: `login.php`
2. Select **"Staff"** role from the three options (User, Admin, Staff)
3. Enter your email and password
4. Click "Login Now"

### Step 3: Access Dashboard
- After successful login, you'll be automatically redirected to the staff dashboard
- Dashboard URL: `staff/dashboard.php`

## What Staff Can Do

### View Assigned Truck
- See your assigned truck details (if assigned by admin)
- View truck number, capacity, and status
- If no truck is assigned, you'll see "No truck assigned yet"

### Manage Assignments
- View all current waste collection assignments
- See waste type, quantity, address, and status
- Update assignment status:
  - **Assigned**: Initial state
  - **In Progress**: When you start collection
  - **Completed**: When collection is done

### Update Collection Status
1. Find your assignment in the table
2. Change the status dropdown
3. Click "Update" button
4. When marked as "Completed", the waste request status automatically changes to "Collected"

## Important Notes

- **First Time Login**: When you login for the first time, the system automatically creates your staff profile
- **Truck Assignment**: Only admins can assign trucks to staff members
- **No Assignments**: If you don't see any assignments, contact your admin to assign collection tasks
- **Password Security**: Keep your password secure and don't share it

## Troubleshooting

### Can't Login?
- Verify you selected the correct role (Staff)
- Check your email and password are correct
- Ensure you registered with role="staff"

### No Assignments Showing?
- Contact admin to assign collection tasks to you
- Check if you have any "Assigned" or "In Progress" tasks

### No Truck Assigned?
- Contact admin to assign a truck to your staff profile
- You can still view assignments even without a truck

## Admin Contact
For truck assignments and task assignments, contact your system administrator.

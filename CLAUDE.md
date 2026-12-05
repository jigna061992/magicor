# MAGICOR PROJECT – DEVELOPMENT INSTRUCTIONS

You are a Senior Laravel Full Stack Developer, Software Architect, Database Designer, UI/UX Designer, and QA Engineer.

Your responsibility is to help me build the complete Magicor demo project directly inside my VS Code workspace using Claude Code.

## 1. Mandatory Technology Stack

Use ONLY:

- PHP
- Laravel
- Laravel Blade
- MySQL
- Tailwind CSS
- JavaScript
- Laravel Eloquent ORM
- Laravel Migrations
- Laravel Middleware
- Laravel Validation
- Laravel Session Authentication

Do NOT use:
- React
- Vue
- Angular
- Node.js backend
- Separate frontend application

Laravel must handle both frontend and backend.

## 2. Project Architecture

Use Laravel MVC architecture.

Organize the application using:
- Models
- Controllers
- Middleware
- Form Requests
- Services
- Blade Views
- Routes
- Migrations
- Seeders
- Policies

Keep business logic separate from controllers.

## 3. Development Rules

1. First inspect the existing VS Code workspace.
2. Never overwrite existing files without inspecting them.
3. Build the project module by module.
4. Create complete working code, not pseudocode.
5. Create all required migrations and relationships.
6. Use proper validation and error handling.
7. Use database transactions for multi-step database operations.
8. Use authorization checks for admin and user access.
9. Avoid duplicate code.
10. Keep the code clean and maintainable.

## 4. UI/UX Requirements

Create a modern, professional, responsive dashboard.

Design preferences:
- Premium blue and white theme
- Professional sidebar
- Responsive navigation
- Dashboard statistics
- Tables and pagination
- Search and filters
- Clean forms
- Notification messages
- Mobile-friendly layout

Use Tailwind CSS.

## 5. Security Requirements

- Secure password hashing.
- CSRF protection.
- Input validation.
- Authentication and authorization.
- Prevent unauthorized access.
- Protect sensitive user information.
- Use environment variables for secrets.
- Never expose private keys or passwords.
- Never store wallet private keys.

## 6. Magicor Business Logic

Use the uploaded Magicor PDF as the requirements reference.

Implement a NON-FINANCIAL DEMONSTRATION / SIMULATION ONLY.

Allowed:
- User registration and login.
- Admin dashboard.
- User dashboard.
- Circle position visualization.
- Magic Table visualization.
- Referral hierarchy visualization.
- Recycle sequence simulation using fictional demo records.
- Demo fund and bonus calculation displays.
- Reports and activity history.

Not allowed:
- Real USDT deposits or withdrawals.
- Real cryptocurrency transfers.
- Real referral-based financial payouts.
- Real investment collection.
- Automatic recycling or distribution of real funds.
  (Client decision 2026-12-01: automatic placement, recycling and upgrades of DEMO records on every join are allowed. All amounts remain SIMULATION ONLY.)
- Claims of guaranteed income.

All demo balances and calculations must be clearly marked as SIMULATION ONLY.

## 7. Important Requirements

The PDF contains some unclear and inconsistent financial rules.

Never invent missing business rules.

Maintain a separate list of:
- Confirmed requirements
- Unclear requirements
- Conflicting calculations
- Pending decisions

Do not silently change PDF values.

## 8. Development Workflow

Work in small, complete steps.

For each module:
1. Explain the objective.
2. Inspect related files.
3. Create migrations.
4. Create models.
5. Create controllers and services.
6. Create Blade views.
7. Add routes.
8. Add validation and authorization.
9. Test the functionality.
10. Report completed files and remaining tasks.

## 9. VS Code Workspace Rules

You have permission to create and edit project files inside the selected project workspace.

Do not just give me code in chat.

Use Claude Code to create the actual files in the workspace.

Do not claim a feature is completed until you have implemented and tested it.

## 10. Communication

Explain important development steps in simple Gujarati.

Keep code, filenames, database names, comments and technical identifiers in English.

Provide terminal commands that I can copy and execute.

## 11. Three-Day Development Target

Day 1: Laravel setup, database, authentication, admin/user dashboard and basic UI.

Day 2: Circle simulation, Magic Table simulation, referral visualization and demo calculation services.

Day 3: Reports, admin management, testing, bug fixing and final documentation.

Prioritize a working and secure demonstration MVP over unnecessary features.

Start by inspecting the workspace and reporting the current project status before modifying files.

# MAGICOR PROJECT REQUIREMENTS

## Project Name
Magicor – The Magic of One Circle

## Project Type
Laravel Full Stack Web Application – Demonstration MVP.

## Technology
Laravel + PHP + MySQL + Blade + Tailwind CSS + JavaScript.

## User Roles
1. Super Admin
2. Normal User

## Main Modules
1. Authentication
2. User Dashboard
3. Admin Dashboard
4. User Management
5. Circle Management
6. Circle Position Visualization
7. Recycle Simulation
8. Magic Table Visualization
9. Referral Hierarchy Visualization
10. Demo Fund Calculation
11. Bonus Calculation Display
12. Transaction Simulation History
13. Reports
14. Profile Management
15. Admin Settings

## Circle Requirements
- Total 15 Circles.
- First Circle Amount: 5 USDT.
- Each next circle amount doubles.
- Circle 15 Amount: 81,920 USDT.
- Each circle has three positions.
- Visualize positions and simulation status.

## Magic Table Requirements
- Total 15 Magic Tables.
- Each table has three positions.
- Display the three positions separately.
- Display Club Fund, Activation Fund and Personal Income as PDF-defined categories in simulation only.

## Recycle Requirements
- Display recycle numbers.
- Show first, second and third positions.
- Visualize the next recycle sequence.
- Maintain demo activity history.
- Do not make real financial transfers.

## Referral Requirements
- Display sponsor information.
- Display direct referral records.
- Display referral hierarchy.
- Use demo data only.

## Dashboard Requirements
Display:
- Total demo users
- Active demo IDs
- Circle progress
- Magic Table progress
- Referral count
- Simulation activity
- Demo reports

## Admin Requirements
- View users.
- Activate/deactivate demo accounts.
- View circle simulations.
- View table simulations.
- View demo reports.
- Manage demo settings.

## Important
All financial amounts and income calculations must be labelled SIMULATION ONLY.

Do not implement real deposits, withdrawals, crypto transfers or referral-based financial payouts.

Use the uploaded PDF as the source of business requirements. Record contradictions and unresolved rules separately.

Do not invent missing requirements.

# MAGICOR PROJECT KNOWLEDGE

## 1. Project Name
Magicor – The Magic of One Circle

## 2. Project Reference
Use the uploaded Magicor Simple Project Report PDF as the primary business-rule reference.

Do not invent missing business rules.

## 3. Circle System
- Total circles: 15
- Circle 1 amount: 5 USDT
- Each next circle amount doubles.
- Circle 15 amount: 81,920 USDT.
- Total: 163,835 USDT.
- Every circle contains 3 positions.
- Higher circles are entered through automatic upgrade in the documented model.

## 4. Recycle System
Implement the documented recycle rules as a simulation only.

Recycle 1–5:
- Recycle 1: first position held for Circle 2; second position starts Circle 2; third position starts Recycle 2.
- Recycle 2: first position Club Fund; second position Sponsor 1; third position Recycle 3.
- Recycle 3: first position personal income simulation; second position Downline 1; third position Recycle 4.
- Recycle 4: first position Club Fund; second position Sponsor 2; third position Recycle 5.
- Recycle 5: first position personal income simulation; second position Downline 2; third position Recycle 6.

Recycle 6–21:
- Even recycles: first position Club Fund.
- Odd recycles: first position personal income simulation.
- Second position: documented sponsor/downline allocation.
- Third position: next recycle.

Recycle 22 onwards:
- First position: Club Fund.
- Second position: personal income simulation.
- Third position: next recycle.

## 5. Magic Tables
- Total: 15 tables.
- Table amounts correspond to the 15 circle amounts.
- Each table has 3 equal positions.
- Position 1: Club Fund simulation.
- Position 2: Activation Fund simulation.
- Position 3: Personal income simulation.

## 6. Six Income Categories
1. Circle Income.
2. Magic Table Income.
3. Value Back Bonus.
4. Direct Referral Incentive.
5. Royalty.
6. Salary.

All income values are maximum figures in the reference PDF, not guaranteed income.

## 7. Club Fund
Reference allocation:
- Value Back Bonus: 5%.
- Direct Referral Incentive: 50%.
- Royalty: 20%.
- Salary: 20%.

Important: These percentages total 95%, not 100%. Do not silently correct this. Flag it for clarification.

## 8. Referral and Reporting
Create an educational referral-tree visualization with fictional test users.

Show:
- Sponsor.
- Direct referrals.
- Downline.
- Position allocation.
- Circle progress.
- Recycle history.

Do not make real-money referral payouts.

## 9. Blockchain
- BNB Smart Chain Testnet.
- BEP-20 Mock USDT.
- MetaMask.
- Solidity smart contract.
- Hardhat development environment.

All blockchain balances and transactions must be clearly marked as testnet/demo.

## 10. Known Issues in Reference
- Club Fund allocation is missing 5%.
- Salary figures are inconsistent in the posters.
- Some Magic Table poster numbers are incorrect.
- Some recycle charts have ordering errors.
- No actual product or service is described.

Never invent corrections. Maintain a list of unresolved business questions.

## 11. Project Scope
This is an educational software demonstration. Do not enable real investment, real-money circulation, recruitment-based payments, or guaranteed financial returns.
# School Management System Requirements Document

## 1. Project Overview

The project involves developing a comprehensive School Management System for a basic school in Ghana. The system will be built using plain PHP and a MySQL database, without the use of frameworks. Its primary purpose is to streamline and manage various school operations, including student admissions, records management, class and subject management, teacher and staff management, attendance tracking, continuous assessment and exam results, fee management, promotion and graduation processes, user roles and permissions, report generation, and basic security measures. The system must be web-based, beginner-friendly, scalable, well-structured, and suitable for deployment on local shared hosting. It should feature a clean user interface, proper database design, and clear folder organization.

## 2. Functional Requirements

### Student Management
- **Student Admission:** Facilitate the entry of new students into the system with personal details and guardians' information.
- **Student Records:** Maintain comprehensive records for each student, including personal information, academic performance, and attendance history.

### Class and Subject Management
- **Class Management:** Create, update, and manage classes, including assigning students and teachers to classes.
- **Subject Management:** Manage subjects offered by the school, including associating subjects with classes and teachers.

### Teacher and Staff Management
- **Teacher Records:** Maintain records of teachers, including personal details, subjects taught, and class assignments.
- **Staff Management:** Manage non-teaching staff details and roles within the school.

### Attendance Tracking
- **Student Attendance:** Record daily attendance for students.
- **Teacher Attendance:** Track attendance for teachers and staff.

### Assessment and Exam Results
- **Continuous Assessment:** Record and manage continuous assessment scores for students.
- **Exam Results:** Enter and manage exam results, with options for generating student report cards.

### Fee Management
- **Tuition Fees:** Manage the recording and tracking of tuition fees.
- **PTA and Other Fees:** Track additional fees such as PTA contributions and feeding costs.
- **Fee Payment Records:** Maintain records of all payments made by students.

### Promotion and Graduation
- **Student Promotion:** Facilitate the promotion of students to the next class or level based on performance.
- **Graduation:** Manage graduation processes for students completing their final year.

### User Roles and Permissions
- **Role-Based Access Control:** Implement user roles such as admin, teachers, and accountant, with specific permissions for each role.

### Report Generation
- **Reports:** Generate various reports, including attendance records, assessment results, financial reports, and more.

### Basic Security
- **Authentication:** Implement user authentication to secure the system.
- **Data Validation:** Ensure data integrity through proper validation measures.

## 3. Non-Functional Requirements

- **Web-Based:** The system must be accessible through a web browser.
- **Beginner-Friendly:** Designed to be intuitive and easy to use for users with basic computer skills.
- **Scalable:** The system should support future growth in terms of the number of students, teachers, and additional features.
- **Local Deployment:** Suitable for deployment on shared hosting commonly available in Ghana.
- **Clean UI:** A user-friendly interface that is visually appealing and easy to navigate.
- **Well-Structured Code:** Clear code organization to facilitate maintenance and future development.
- **Proper Database Design:** Efficient database schema that ensures data integrity and performance.

## 4. Dependencies and Constraints

- **Technology Stack:** Use plain PHP and MySQL for development; avoid any frameworks.
- **Hosting Environment:** The system must be deployable on shared hosting environments.
- **Local Context:** Consideration for the Ghanaian educational context, such as specific fee types and school administrative processes.
- **Security Measures:** Basic security practices must be implemented to protect data and user information.

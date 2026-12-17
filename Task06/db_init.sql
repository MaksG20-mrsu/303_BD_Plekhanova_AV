
PRAGMA foreign_keys = ON;


CREATE TABLE employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT UNIQUE,
    position TEXT NOT NULL DEFAULT 'master' CHECK (position IN ('master', 'admin', 'manager')),
    salary_percent INTEGER NOT NULL DEFAULT 30 CHECK (salary_percent BETWEEN 0 AND 100),
    hire_date DATE NOT NULL DEFAULT CURRENT_DATE,
    fire_date DATE,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    CHECK (
        (is_active = 1 AND fire_date IS NULL) OR 
        (is_active = 0 AND fire_date IS NOT NULL)
    )
);

 CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL UNIQUE,
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    price REAL NOT NULL CHECK (price >= 0)
);


CREATE TABLE shifts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    employee_id INTEGER NOT NULL,
    shift_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT,
    CHECK (end_time > start_time),
    UNIQUE (employee_id, shift_date, start_time)
);


CREATE TABLE clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    employee_id INTEGER NOT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME,
    status TEXT NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled', 'completed', 'cancelled', 'no_show')),
    completed_at DATETIME,
    total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT
);


CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    price_at_moment REAL NOT NULL CHECK (price_at_moment >= 0),
    PRIMARY KEY (appointment_id, service_id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);




INSERT INTO employees (full_name, phone, position, salary_percent, hire_date, fire_date, is_active) VALUES
('Иванов Иван Иванович', '+79990001122', 'master', 40, '2023-01-10', NULL, 1),
('Петров Петр Петрович', '+79990001133', 'master', 35, '2022-05-01', '2024-06-01', 0),
('Сидорова Анна Сергеевна', '+79990001144', 'admin', 0, '2023-03-15', NULL, 1);


INSERT INTO services (title, duration_minutes, price) VALUES
('Замена масла', 30, 1500.00),
('Шиномонтаж (комплект)', 60, 3000.00),
('Диагностика ходовой', 45, 2000.00);


INSERT INTO shifts (employee_id, shift_date, start_time, end_time) VALUES
(1, '2024-06-10', '09:00', '18:00'),
(1, '2024-06-11', '09:00', '18:00'),
(2, '2024-05-20', '10:00', '19:00');

INSERT INTO clients (full_name, phone) VALUES
('Смирнов Алексей', '+79995556677'),
('Кузнецова Мария', '+79995556688');


INSERT INTO appointments (client_id, employee_id, start_datetime, end_datetime, status, completed_at, total_amount) VALUES
(1, 1, '2024-06-10 10:00:00', '2024-06-10 10:30:00', 'completed', '2024-06-10 10:30:00', 1500.00),
(2, 1, '2024-06-11 12:00:00', '2024-06-11 13:00:00', 'scheduled', NULL, 3000.00),
(1, 2, '2024-05-20 11:00:00', '2024-05-20 12:00:00', 'completed', '2024-05-20 12:00:00', 2000.00);


INSERT INTO appointment_services (appointment_id, service_id, quantity, price_at_moment) VALUES
(1, 1, 1, 1500.00),
(2, 2, 1, 3000.00),
(3, 3, 1, 2000.00);
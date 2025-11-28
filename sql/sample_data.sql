-- Sample Data for Pet Vaccination Log CMS
-- Use this file to populate the database with test data

USE pet_vaccination_cms;

-- Insert sample vaccine types
INSERT INTO vaccine_types (name, species, description, frequency_months) VALUES
('Rabies', 'Dog', 'Rabies vaccination for dogs', 12),
('DHPP', 'Dog', 'Distemper, Hepatitis, Parvovirus, Parainfluenza combination vaccine', 12),
('Bordetella', 'Dog', 'Kennel cough vaccination', 6),
('Lyme Disease', 'Dog', 'Lyme disease vaccination for dogs in endemic areas', 12),
('Canine Influenza', 'Dog', 'Dog flu vaccination', 12),
('FVRCP', 'Cat', 'Feline Viral Rhinotracheitis, Calicivirus, Panleukopenia combination vaccine', 12),
('Rabies', 'Cat', 'Rabies vaccination for cats', 12),
('FeLV', 'Cat', 'Feline Leukemia vaccination', 12),
('FIV', 'Cat', 'Feline Immunodeficiency Virus vaccination', 12),
('Myxomatosis', 'Rabbit', 'Myxomatosis vaccination for rabbits', 6),
('VHD', 'Rabbit', 'Viral Hemorrhagic Disease vaccination', 12);

-- Insert sample users (passwords are hashed for 'password123')
INSERT INTO users (username, email, password_hash, first_name, last_name, user_type) VALUES
('john_doe', 'john.doe@email.com', '$2y$10$fASR9aflesY6qRHiWPTI6uRaSLZ9GCKC6j6KABdAdeTA..kKTkcIS', 'John', 'Doe', 'owner'),
('jane_smith', 'jane.smith@email.com', '$2y$10$ypMpM0bfw1O0GVoEvMLlCOntC9AIBB.qqLYJSXkPy5OTKmyzmyHVS', 'Jane', 'Smith', 'owner'),
('dr_wilson', 'dr.wilson@vetclinic.com', '$2y$10$5NGf6svJVs2FANkelzHvYeOBWGYclPlcma/IEmmJSQoIkLFZJFNvC', 'Sarah', 'Wilson', 'veterinarian'),
('pet_lover', 'pet.lover@email.com', '$2y$10$3BlhEz2YZN5beeGhN2sK2OKVOk9.f0JQP98GOXer58CBWUmd04hyW', 'Mike', 'Johnson', 'owner');

-- Insert sample pets
INSERT INTO pets (user_id, name, species, breed, date_of_birth, gender, weight, color, microchip_number, notes) VALUES
(1, 'Buddy', 'Dog', 'Golden Retriever', '2020-03-15', 'male', 32.5, 'Golden', '123456789012345', 'Very friendly and energetic dog'),
(1, 'Whiskers', 'Cat', 'Siamese', '2019-07-22', 'female', 4.2, 'Cream and brown', '987654321098765', 'Indoor cat, very vocal'),
(2, 'Max', 'Dog', 'German Shepherd', '2018-11-08', 'male', 38.0, 'Black and tan', '456789123456789', 'Well-trained guard dog'),
(2, 'Luna', 'Cat', 'Persian', '2021-01-30', 'female', 3.8, 'White', '321654987321654', 'Long-haired, requires regular grooming'),
(4, 'Charlie', 'Dog', 'Labrador Mix', '2019-05-12', 'male', 28.3, 'Chocolate', '789123456789123', 'Rescue dog, very gentle with children'),
(4, 'Snowball', 'Rabbit', 'Holland Lop', '2022-02-14', 'female', 1.5, 'White', NULL, 'House rabbit, litter trained');

-- Insert sample vaccination records
INSERT INTO vaccination_records (pet_id, vaccine_type_id, vaccine_name, date_administered, next_due_date, veterinarian_name, veterinarian_clinic, batch_number, notes) VALUES
(1, 1, 'Rabies', '2023-03-15', '2024-03-15', 'Dr. Sarah Wilson', 'Happy Paws Veterinary Clinic', 'RAB2023001', 'Annual rabies vaccination'),
(1, 2, 'DHPP', '2023-03-15', '2024-03-15', 'Dr. Sarah Wilson', 'Happy Paws Veterinary Clinic', 'DHPP2023001', 'Annual combination vaccine'),
(1, 3, 'Bordetella', '2023-09-15', '2024-03-15', 'Dr. Sarah Wilson', 'Happy Paws Veterinary Clinic', 'BORD2023001', 'Kennel cough prevention'),
(2, 6, 'FVRCP', '2023-07-22', '2024-07-22', 'Dr. Michael Brown', 'City Animal Hospital', 'FVRCP2023001', 'Annual feline combination vaccine'),
(2, 7, 'Rabies', '2023-07-22', '2024-07-22', 'Dr. Michael Brown', 'City Animal Hospital', 'FRAB2023001', 'Annual rabies vaccination for cats'),
(3, 1, 'Rabies', '2023-11-08', '2024-11-08', 'Dr. Sarah Wilson', 'Happy Paws Veterinary Clinic', 'RAB2023002', 'Annual rabies vaccination'),
(3, 2, 'DHPP', '2023-11-08', '2024-11-08', 'Dr. Sarah Wilson', 'Happy Paws Veterinary Clinic', 'DHPP2023002', 'Annual combination vaccine'),
(4, 6, 'FVRCP', '2023-01-30', '2024-01-30', 'Dr. Emily Davis', 'Pet Care Center', 'FVRCP2023002', 'Annual feline combination vaccine'),
(5, 1, 'Rabies', '2023-05-12', '2024-05-12', 'Dr. Sarah Wilson', 'Happy Paws Veterinary Clinic', 'RAB2023003', 'Annual rabies vaccination'),
(5, 2, 'DHPP', '2023-05-12', '2024-05-12', 'Dr. Sarah Wilson', 'Happy Paws Veterinary Clinic', 'DHPP2023003', 'Annual combination vaccine'),
(6, 10, 'Myxomatosis', '2023-08-14', '2024-02-14', 'Dr. Lisa Chen', 'Exotic Pet Clinic', 'MYX2023001', 'Myxomatosis prevention for rabbits'),
(6, 11, 'VHD', '2023-08-14', '2024-08-14', 'Dr. Lisa Chen', 'Exotic Pet Clinic', 'VHD2023001', 'Viral Hemorrhagic Disease vaccination');

-- Insert sample reminders for upcoming vaccinations
INSERT INTO reminders (pet_id, vaccine_type_id, reminder_date, status) VALUES
(1, 1, '2024-02-15', 'pending'),
(1, 2, '2024-02-15', 'pending'),
(2, 6, '2024-06-22', 'pending'),
(2, 7, '2024-06-22', 'pending'),
(3, 1, '2024-10-08', 'pending'),
(3, 2, '2024-10-08', 'pending'),
(4, 6, '2023-12-30', 'pending'),
(5, 1, '2024-04-12', 'pending'),
(5, 2, '2024-04-12', 'pending'),
(6, 10, '2024-01-14', 'pending');


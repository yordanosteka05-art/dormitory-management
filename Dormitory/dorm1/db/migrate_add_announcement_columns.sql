-- Migration script to add missing columns to announcements table
-- Run this script in phpMyAdmin or MySQL command line
-- If you get "Duplicate column" errors, those columns already exist - that's fine

USE dormitory_management;

-- Add image_path column
ALTER TABLE announcements 
ADD COLUMN image_path VARCHAR(500) AFTER content;

-- Add block_name column
ALTER TABLE announcements 
ADD COLUMN block_name VARCHAR(50) AFTER image_path;

-- Add floor_number column
ALTER TABLE announcements 
ADD COLUMN floor_number VARCHAR(10) AFTER block_name;

-- Add room_number column
ALTER TABLE announcements 
ADD COLUMN room_number VARCHAR(10) AFTER floor_number;

-- Update target_audience ENUM to include Block, Floor, Room
ALTER TABLE announcements 
MODIFY COLUMN target_audience ENUM('All', 'Students', 'Wardens', 'Block', 'Floor', 'Room') DEFAULT 'All';

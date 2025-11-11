-- Add pattern_details and marked_numbers columns to game_history table
ALTER TABLE game_history 
ADD COLUMN pattern_details TEXT DEFAULT NULL COMMENT 'JSON details of winning pattern',
ADD COLUMN marked_numbers TEXT DEFAULT NULL COMMENT 'JSON array of marked numbers on bingo card';

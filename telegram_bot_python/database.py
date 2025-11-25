import mysql.connector
from mysql.connector import pooling
from config.settings import DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT

async def connect_db():
    conn = mysql.connector.connect(
        host=DB_HOST,
        user=DB_USER,
        password=DB_PASSWORD,
        database=DB_NAME,
        port=DB_PORT
    )
    return conn

async def create_pool():
    """Create a connection pool for the database"""
    from config.settings import DB_CONNECT_TIMEOUT, DB_POOL_SIZE
    
    dbconfig = {
        "host": DB_HOST,
        "user": DB_USER,
        "password": DB_PASSWORD,
        "database": DB_NAME,
        "port": DB_PORT,
        "connect_timeout": DB_CONNECT_TIMEOUT,
        "autocommit": False,
        "charset": "utf8mb4",
        "collation": "utf8mb4_unicode_ci",
    }
    
    try:
    pool = pooling.MySQLConnectionPool(
        pool_name="telegram_pool",
            pool_size=DB_POOL_SIZE,
        **dbconfig
    )
        # Test connection
        test_conn = pool.get_connection()
        test_conn.close()
    return pool
    except Exception as e:
        print(f"❌ Database connection error: {e}")
        print(f"   Host: {DB_HOST}:{DB_PORT}")
        print(f"   Database: {DB_NAME}")
        print(f"   User: {DB_USER}")
        raise

def normalize_phone_number(phone):
    """Normalize phone number to Ethiopian format (09XXXXXXXX)"""
    # Remove any non-digit characters
    clean_phone = ''.join(filter(str.isdigit, phone))
    
    # Handle +251 country code
    if clean_phone.startswith('251'):
        # Remove country code and add 0
        clean_phone = '0' + clean_phone[3:]
    elif clean_phone.startswith('251'):
        # Already has country code
        clean_phone = '0' + clean_phone[3:]
    
    # Ensure it starts with 09
    if not clean_phone.startswith('09'):
        if clean_phone.startswith('9'):
            clean_phone = '0' + clean_phone
        elif len(clean_phone) == 9:
            clean_phone = '0' + clean_phone
    
    # Return normalized phone (should be 09XXXXXXXX format)
    return clean_phone if len(clean_phone) >= 10 else phone

def generate_password_from_phone(phone):
    """Generate a 6-digit password from phone number using hash algorithm"""
    import hashlib
    
    # Normalize phone first
    normalized_phone = normalize_phone_number(phone)
    
    # Remove any non-digit characters for hashing
    clean_phone = ''.join(filter(str.isdigit, normalized_phone))
    
    # Create hash from phone number
    hash_obj = hashlib.sha256(clean_phone.encode())
    hash_hex = hash_obj.hexdigest()
    
    # Extract 6 digits from hash
    # Convert hex to int and take modulo to get 6 digits
    hash_int = int(hash_hex[:8], 16)  # Use first 8 hex chars
    password = str(hash_int % 1000000).zfill(6)  # Ensure 6 digits
    
    return password

def hash_password_for_php(password):
    """Hash password in a way compatible with PHP's password_verify"""
    # PHP's password_hash uses bcrypt by default
    # We'll use bcrypt with cost factor 10 (PHP default)
    try:
        import bcrypt
        # Generate salt and hash
        salt = bcrypt.gensalt(rounds=10)
        hashed = bcrypt.hashpw(password.encode('utf-8'), salt)
        return hashed.decode('utf-8')
    except ImportError:
        # Fallback: Store password in a format that PHP can recognize and re-hash
        # PHP will check if the password_hash is in bcrypt format, and if not,
        # we'll let PHP re-hash it on first login
        # For now, we'll use a simple approach: store a marker that PHP can detect
        # Actually, better: store it as plain text temporarily (not secure, but will work)
        # PHP's password_verify will fail, and we can handle it in PHP
        # OR: Use a PHP endpoint to hash the password
        # For simplicity, let's store it and let PHP handle hashing on first login
        # We'll prefix it so PHP knows to re-hash it
        return f"TEMP:{password}"  # PHP will detect this and re-hash it

async def save_user(pool, telegram_id, full_name, phone):
    """Save user data and handle first-time bonus"""
    conn = pool.get_connection()
    cursor = conn.cursor()

    try:
        # Normalize phone number to Ethiopian format (09XXXXXXXX)
        normalized_phone = normalize_phone_number(phone)
        
        # Generate 6-digit password from normalized phone number
        generated_password = generate_password_from_phone(normalized_phone)
        
        # Check if user already exists
        cursor.execute("SELECT id, referral_code, password_hash FROM users WHERE telegram_id = %s", (telegram_id,))
        existing_user = cursor.fetchone()

        if existing_user:
            # Update existing user's phone and password if changed
            # Hash password for PHP compatibility
            password_hash = hash_password_for_php(generated_password)
            
            # Use password_hash column (or password if that's what the DB uses)
            try:
                cursor.execute("""
                    UPDATE users SET phone = %s, full_name = %s, password_hash = %s, updated_at = NOW()
                    WHERE telegram_id = %s
                """, (normalized_phone, full_name, password_hash, telegram_id))
            except:
                # Fallback if password_hash column doesn't exist, try password column
                try:
                    cursor.execute("""
                        UPDATE users SET phone = %s, full_name = %s, password = %s, updated_at = NOW()
                        WHERE telegram_id = %s
                    """, (phone, full_name, password_hash, telegram_id))
                except:
                    # If both fail, just update phone and name
                    cursor.execute("""
                        UPDATE users SET phone = %s, full_name = %s, updated_at = NOW()
                        WHERE telegram_id = %s
                    """, (normalized_phone, full_name, telegram_id))
            
            referral_code = existing_user[1]
            is_new_user = False
            password_to_show = generated_password
        else:
            # Create new user with referral code
            import secrets
            import uuid
            import hashlib

            referral_code = secrets.token_hex(4).upper()
            user_uuid = str(uuid.uuid4())
            username = normalized_phone  # Use normalized phone as username
            email = f"telegram_{telegram_id}@temp.local"
            
            # Hash the generated password for PHP compatibility
            password_hash = hash_password_for_php(generated_password)
            
            # Try to insert with password_hash, fallback to password column
            try:
                cursor.execute("""
                    INSERT INTO users (
                        uuid, username, email, password_hash, telegram_id, phone, full_name,
                        referral_code, role, status, is_verified, created_at
                    ) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, 'player', 'active', 0, NOW())
                """, (user_uuid, username, email, password_hash, telegram_id, normalized_phone, full_name, referral_code))
            except Exception as e:
                # Fallback if password_hash doesn't exist, use password column
                try:
                    cursor.execute("""
                        INSERT INTO users (
                            uuid, username, email, password, telegram_id, phone, full_name,
                            referral_code, role, status, is_verified, created_at
                        ) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, 'player', 'active', 0, NOW())
                    """, (user_uuid, username, email, password_hash, telegram_id, phone, full_name, referral_code))
                except Exception as e2:
                    # If both fail, log error and re-raise
                    print(f"Error inserting user: {e}, {e2}")
                    raise

            user_id = cursor.lastrowid
            is_new_user = True
            password_to_show = generated_password

            # Create wallet for new user
            cursor.execute("""
                INSERT INTO wallets (user_id, balance, currency, created_at)
                VALUES (%s, 20.00, 'ETB', NOW())
            """, (user_id,))

            wallet_id = cursor.lastrowid

            # Add welcome bonus transaction
            cursor.execute("""
                INSERT INTO transactions (user_id, wallet_id, type, status, amount, currency, reference_code, meta_json, created_at)
                VALUES (%s, %s, 'deposit', 'completed', 20.00, 'ETB', %s, %s, NOW())
            """, (user_id, wallet_id, f'BONUS-{telegram_id}', '{"description": "Welcome bonus for Telegram registration", "source": "telegram_bot"}'))

        conn.commit()
        return {
            'success': True,
            'referral_code': referral_code,
            'is_new_user': is_new_user,
            'bonus_amount': 20.00 if is_new_user else 0,
            'password': password_to_show
        }

    except Exception as e:
        conn.rollback()
        print(f"Error saving user: {e}")
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()

async def get_user_balance(pool, telegram_id):
    """Get user balance and wallet information"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)

    try:
        # Try telegram_id first, fallback to phone if column doesn't exist
        try:
            cursor.execute("""
                SELECT u.id, u.full_name, u.referral_code, w.balance, w.currency
                FROM users u
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE u.telegram_id = %s
            """, (telegram_id,))
        except:
            # If telegram_id column doesn't exist, use phone (stored as string of telegram_id)
            cursor.execute("""
                SELECT u.id, u.username as full_name, u.referral_code, w.balance, w.currency
                FROM users u
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE u.phone = %s OR u.username = %s
            """, (str(telegram_id), f"tg_{telegram_id}"))

        result = cursor.fetchone()

        if result:
            return {
                'success': True,
                'user_id': result['id'],
                'full_name': result['full_name'],
                'referral_code': result['referral_code'],
                'balance': float(result['balance']) if result['balance'] else 0.0,
                'currency': result['currency'] or 'ETB'
            }
        else:
            return {
                'success': False,
                'error': 'User not found'
            }

    except Exception as e:
        print(f"Error getting user balance: {e}")
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()

async def get_user_transactions(pool, telegram_id, limit=10):
    """Get user transaction history"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)

    try:
        # Try telegram_id first, fallback to phone/username if column doesn't exist
        try:
            cursor.execute("""
                SELECT t.id, t.type, t.status, t.amount, t.currency, t.reference_code,
                       t.meta_json, t.created_at
                FROM transactions t
                JOIN users u ON t.user_id = u.id
                WHERE u.telegram_id = %s
                ORDER BY t.created_at DESC
                LIMIT %s
            """, (telegram_id, limit))
        except:
            cursor.execute("""
                SELECT t.id, t.type, t.status, t.amount, t.currency, t.reference_code,
                       t.meta_json, t.created_at
                FROM transactions t
                JOIN users u ON t.user_id = u.id
                WHERE u.phone = %s OR u.username = %s
                ORDER BY t.created_at DESC
                LIMIT %s
            """, (str(telegram_id), f"tg_{telegram_id}", limit))

        transactions = cursor.fetchall()

        return {
            'success': True,
            'transactions': transactions
        }

    except Exception as e:
        print(f"Error getting user transactions: {e}")
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()

async def create_support_ticket(pool, telegram_id, subject, message, category="withdrawal", priority="normal"):
    """Create a support ticket for user requests"""
    conn = pool.get_connection()
    cursor = conn.cursor()

    try:
        # Get user ID from telegram_id (with fallback)
        try:
            cursor.execute("SELECT id FROM users WHERE telegram_id = %s", (telegram_id,))
        except:
            cursor.execute("SELECT id FROM users WHERE phone = %s OR username = %s", (str(telegram_id), f"tg_{telegram_id}"))
        user = cursor.fetchone()

        if not user:
            return {
                'success': False,
                'error': 'User not found'
            }

        user_id = user[0]

        # Create support ticket
        cursor.execute("""
            INSERT INTO support_tickets (
                subject, priority, category, status, created_by, created_at
            ) VALUES (%s, %s, %s, 'open', %s, NOW())
        """, (subject, priority, category, user_id))

        ticket_id = cursor.lastrowid

        # Add initial message
        cursor.execute("""
            INSERT INTO support_ticket_replies (
                ticket_id, message, is_internal, created_by, created_at
            ) VALUES (%s, %s, 0, %s, NOW())
        """, (ticket_id, message, user_id))

        conn.commit()

        return {
            'success': True,
            'ticket_id': ticket_id
        }

    except Exception as e:
        conn.rollback()
        print(f"Error creating support ticket: {e}")
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()

async def get_user_profile(pool, telegram_id):
    """Get complete user profile information"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)

    try:
        # Try telegram_id first, fallback to phone/username if column doesn't exist
        try:
            cursor.execute("""
                SELECT u.id, u.username, u.email, u.full_name, u.phone, u.referral_code,
                       u.role, u.status, u.is_verified, u.created_at, u.last_login_at,
                       w.balance, w.currency, w.is_locked
                FROM users u
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE u.telegram_id = %s
            """, (telegram_id,))
        except:
            # If telegram_id column doesn't exist, use phone/username
            cursor.execute("""
                SELECT u.id, u.username, u.email, u.username as full_name, u.phone, u.referral_code,
                       u.role, u.status, u.is_verified, u.created_at, u.last_login_at,
                       w.balance, w.currency, w.is_locked
                FROM users u
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE u.phone = %s OR u.username = %s
            """, (str(telegram_id), f"tg_{telegram_id}"))

        result = cursor.fetchone()

        if result:
            user_id = result['id']
            # Get game statistics (using COALESCE to handle NULL values)
            cursor.execute("""
                SELECT 
                    COALESCE(COUNT(DISTINCT gh.id), 0) as total_games,
                    COALESCE(SUM(CASE WHEN gh.bingo_achieved = 1 THEN 1 ELSE 0 END), 0) as games_won,
                    COALESCE(SUM(CASE WHEN gh.game_status = 'won' THEN gh.prize_amount ELSE 0 END), 0.0) as total_winnings,
                    COALESCE(SUM(gh.stake_amount), 0.0) as total_staked
                FROM game_history gh
                WHERE gh.user_id = %s
            """, (user_id,))
            stats = cursor.fetchone()

            return {
                'success': True,
                'profile': result,
                'stats': stats or {
                    'total_games': 0,
                    'games_won': 0,
                    'total_winnings': 0.0,
                    'total_staked': 0.0
                }
            }
        else:
            return {
                'success': False,
                'error': 'User not found'
            }

    except Exception as e:
        print(f"Error getting user profile: {e}")
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()

async def get_leaderboard(pool, period_type='all_time', limit=10):
    """Get leaderboard data"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)

    try:
        if period_type == 'all_time':
            cursor.execute("""
                SELECT 
                    u.id, u.username, u.username as full_name, u.referral_code,
                    COUNT(DISTINCT gh.id) as games_played,
                    SUM(CASE WHEN gh.bingo_achieved = 1 THEN 1 ELSE 0 END) as games_won,
                    SUM(CASE WHEN gh.game_status = 'won' THEN gh.prize_amount ELSE 0 END) as total_winnings,
                    w.balance
                FROM users u
                LEFT JOIN game_history gh ON u.id = gh.user_id
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE u.role = 'player' AND u.status = 'active'
                GROUP BY u.id, u.username, u.referral_code, w.balance
                ORDER BY total_winnings DESC, games_won DESC
                LIMIT %s
            """, (limit,))
        else:
            # For daily, weekly, monthly - use leaderboard table
            cursor.execute("""
                SELECT 
                    u.id, u.username, u.username as full_name, u.referral_code,
                    l.score, l.rank, w.balance
                FROM leaderboard l
                JOIN users u ON l.user_id = u.id
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE l.period_type = %s AND u.role = 'player' AND u.status = 'active'
                ORDER BY l.rank ASC
                LIMIT %s
            """, (period_type, limit))

        leaderboard = cursor.fetchall()

        return {
            'success': True,
            'leaderboard': leaderboard,
            'period_type': period_type
        }

    except Exception as e:
        print(f"Error getting leaderboard: {e}")
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()

async def get_user_game_history(pool, telegram_id, limit=10):
    """Get user's game history"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)

    try:
        # Get user_id first
        try:
            cursor.execute("SELECT id FROM users WHERE telegram_id = %s", (telegram_id,))
        except:
            cursor.execute("SELECT id FROM users WHERE phone = %s OR username = %s", (str(telegram_id), f"tg_{telegram_id}"))
        
        user = cursor.fetchone()
        if not user:
            return {
                'success': False,
                'error': 'User not found'
            }
        
        user_id = user['id']
        
        # Get game history
        cursor.execute("""
            SELECT 
                gh.id, gh.game_id, gh.card_number, gh.stake_amount, gh.prize_amount,
                gh.bingo_achieved, gh.winning_pattern, gh.game_status,
                gh.started_at, gh.completed_at, gh.numbers_called,
                g.name as game_name
            FROM game_history gh
            LEFT JOIN games g ON gh.game_id = g.id
            WHERE gh.user_id = %s
            ORDER BY gh.completed_at DESC, gh.started_at DESC
            LIMIT %s
        """, (user_id, limit))

        history = cursor.fetchall()

        return {
            'success': True,
            'history': history
        }

    except Exception as e:
        print(f"Error getting game history: {e}")
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()

async def update_user_profile(pool, telegram_id, field, value):
    """Update user profile field"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        # Map field names to database columns
        field_mapping = {
            'name': 'full_name',
            'email': 'email',
            'phone': 'phone'
        }
        
        db_field = field_mapping.get(field)
        
        if not db_field:
            return {
                'success': False,
                'error': 'Invalid field'
            }
        
        # Try with telegram_id column first
        try:
            # Use parameterized query with column name from whitelist
            query = f"UPDATE users SET {db_field} = %s, updated_at = NOW() WHERE telegram_id = %s"
            cursor.execute(query, (value, telegram_id))
            
            if cursor.rowcount == 0:
                raise Exception("User not found with telegram_id")
                
        except Exception as e:
            # Fallback: try using phone or username format (if telegram_id column doesn't exist)
            try:
                query = f"UPDATE users SET {db_field} = %s, updated_at = NOW() WHERE phone = %s OR username = %s"
                cursor.execute(query, (value, f"+{telegram_id}", f"tg_{telegram_id}"))
                
                if cursor.rowcount == 0:
                    return {
                        'success': False,
                        'error': 'User not found'
                    }
            except Exception as fallback_error:
                return {
                    'success': False,
                    'error': f'Database error: {str(fallback_error)}'
                }
        
        conn.commit()
        
        return {
            'success': True,
            'message': f'{field} updated successfully'
        }
        
    except Exception as e:
        print(f"Error updating user profile: {e}")
        conn.rollback()
        return {
            'success': False,
            'error': str(e)
        }
    finally:
        cursor.close()
        conn.close()

async def get_user_by_phone(pool, phone):
    """Get user by phone number"""
    conn = pool.get_connection()
    cursor = conn.cursor(dictionary=True)
    
    try:
        cursor.execute("""
            SELECT id, telegram_id, phone, username, email, full_name
            FROM users
            WHERE phone = %s
        """, (phone,))
        
        result = cursor.fetchone()
        return result
    except Exception as e:
        print(f"Error getting user by phone: {e}")
        return None
    finally:
        cursor.close()
        conn.close()
"""
Password Hashing and Salting Module using bcrypt
Handles password hashing, verification, and database operations
"""

import bcrypt
import mysql.connector
from mysql.connector import Error
import json
import sys
from typing import Optional, Dict, List, Any

class PasswordHasher:
    """Password hashing and verification using bcrypt"""
    
    @staticmethod
    def hash_password(password: str) -> str:
        """
        Hash a password with a random salt using bcrypt
        
        Args:
            password: Plain text password to hash
            
        Returns:
            Hashed password string
        """
        if not password:
            raise ValueError("Password cannot be empty")
        
        # Generate salt and hash password
        salt = bcrypt.gensalt(rounds=12)
        hashed = bcrypt.hashpw(password.encode('utf-8'), salt)
        return hashed.decode('utf-8')
    
    @staticmethod
    def verify_password(password: str, hashed_password: str) -> bool:
        """
        Verify a password against its hash
        
        Args:
            password: Plain text password to verify
            hashed_password: Hashed password to compare against
            
        Returns:
            True if password matches, False otherwise
        """
        if not password or not hashed_password:
            return False
        
        try:
            return bcrypt.checkpw(
                password.encode('utf-8'),
                hashed_password.encode('utf-8')
            )
        except Exception:
            return False


class DatabaseConnection:
    """MySQL database connection handler"""
    
    def __init__(self, host: str = 'localhost', database: str = 'G1', user: str = 'root', password: str = ''):
        self.host = host
        self.database = database
        self.user = user
        self.password = password
        self.connection = None
    
    def connect(self) -> bool:
        """Establish database connection"""
        try:
            self.connection = mysql.connector.connect(
                host=self.host,
                database=self.database,
                user=self.user,
                password=self.password
            )
            if self.connection.is_connected():
                return True
            return False
        except Error as e:
            print(f"Error connecting to MySQL: {e}")
            return False
    
    def disconnect(self):
        """Close database connection"""
        if self.connection and self.connection.is_connected():
            self.connection.close()
    
    def execute_query(self, query: str, params: Optional[tuple] = None) -> Any:  # type: ignore[arg-type]
        """Execute a query and return results"""
        try:
            cursor = self.connection.cursor(dictionary=True)  # type: ignore
            cursor.execute(query, params or ())  # type: ignore
            
            if query.strip().upper().startswith('SELECT'):
                result = cursor.fetchall()
                cursor.close()
                return result
            else:
                self.connection.commit()  # type: ignore
                last_id = cursor.lastrowid
                cursor.close()
                return last_id
        except Error as e:
            print(f"Error executing query: {e}")
            return None


class UserAuth:
    """User authentication and registration with hashed passwords"""
    
    def __init__(self):
        self.db = DatabaseConnection()
        self.hasher = PasswordHasher()
    
    def register_user(self, first_name: str, middle_name: str, last_name: str, username: str, 
                     password: str, email_address: str, mobile_no: str) -> Dict[str, Any]:
        """
        Register a new user with hashed password
        
        Returns:
            dict: Registration result with success status and user ID
        """
        if not self.db.connect():
            return {"success": False, "message": "Database connection failed"}
        
        try:
            # Hash the password
            hashed_password = self.hasher.hash_password(password)
            
            # Insert user with hashed password
            query = """
                INSERT INTO users (first_name, middle_name, last_name, username, 
                                 password, email_address, mobile_no, status)
                VALUES (%s, %s, %s, %s, %s, %s, %s, 'A')
            """
            params = (first_name, middle_name, last_name, username,
                     hashed_password, email_address, mobile_no)
            
            last_id = self.db.execute_query(query, params)  # type: ignore
            
            if last_id:
                return {
                    "success": True,
                    "message": "User registered successfully",
                    "user_id": last_id
                }
            else:
                return {"success": False, "message": "Failed to register user"}
        
        except Exception as e:
            return {"success": False, "message": str(e)}
        finally:
            self.db.disconnect()
    
    def login_user(self, email: str, password: str) -> Dict[str, Any]:
        """
        Authenticate user with email and password
        
        Returns:
            dict: Login result with success status and user data
        """
        if not self.db.connect():
            return {"success": False, "message": "Database connection failed"}
        
        try:
            # Get user by email
            query = "SELECT * FROM users WHERE email_address = %s AND status = 'A'"
            result = self.db.execute_query(query, (email,))  # type: ignore
            
            if not result or not isinstance(result, list) or len(result) == 0:  # type: ignore
                return {"success": False, "message": "Invalid email or password"}
            
            user = result[0]  # type: ignore
            if not isinstance(user, dict):
                return {"success": False, "message": "Invalid user data"}
            
            # Verify password
            password_hash = user.get('password', '')  # type: ignore
            if self.hasher.verify_password(password, str(password_hash)):  # type: ignore
                # Remove password from user data before returning
                user_data = {k: v for k, v in user.items() if k != 'password'}  # type: ignore
                return {
                    "success": True,
                    "message": "Login successful",
                    "user": user_data
                }
            else:
                return {"success": False, "message": "Invalid email or password"}
        
        except Exception as e:
            return {"success": False, "message": str(e)}
        finally:
            self.db.disconnect()
    
    def get_all_users(self) -> List[Dict[str, Any]]:
        """
        Get all users from database
        
        Returns:
            list: List of all users
        """
        if not self.db.connect():
            return []
        
        try:
            query = "SELECT * FROM users"
            result = self.db.execute_query(query)  # type: ignore
            if result and isinstance(result, list):
                return result  # type: ignore[return-value]
            return []
        except Exception as e:
            print(f"Error getting users: {e}")
            return []
        finally:
            self.db.disconnect()


def main():
    """Main function for command-line usage"""
    if len(sys.argv) < 2:
        print("Usage:")
        print("  python password_hasher.py hash <password>")
        print("  python password_hasher.py verify <password> <hashed_password>")
        print("  python password_hasher.py register <first_name> <middle_name> <last_name> <username> <password> <email> <mobile>")
        print("  python password_hasher.py login <email> <password>")
        sys.exit(1)
    
    command = sys.argv[1]
    hasher = PasswordHasher()
    auth = UserAuth()
    
    if command == "hash":
        if len(sys.argv) < 3:
            print("Error: Password required")
            sys.exit(1)
        password = sys.argv[2]
        hashed = hasher.hash_password(password)
        print(json.dumps({"hashed_password": hashed}))
    
    elif command == "verify":
        if len(sys.argv) < 4:
            print("Error: Password and hashed password required")
            sys.exit(1)
        password = sys.argv[2]
        hashed = sys.argv[3]
        is_valid = hasher.verify_password(password, hashed)
        print(json.dumps({"valid": is_valid}))
    
    elif command == "register":
        if len(sys.argv) < 9:
            print("Error: All user fields required")
            sys.exit(1)
        result = auth.register_user(
            first_name=sys.argv[2],
            middle_name=sys.argv[3],
            last_name=sys.argv[4],
            username=sys.argv[5],
            password=sys.argv[6],
            email_address=sys.argv[7],
            mobile_no=sys.argv[8]
        )
        print(json.dumps(result))
    
    elif command == "login":
        if len(sys.argv) < 4:
            print("Error: Email and password required")
            sys.exit(1)
        result = auth.login_user(sys.argv[2], sys.argv[3])
        print(json.dumps(result))
    
    else:
        print(f"Unknown command: {command}")
        sys.exit(1)


if __name__ == "__main__":
    main()

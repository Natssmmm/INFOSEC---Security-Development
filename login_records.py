"""
Login Record Management
Tracks user login activities
"""

import json
from datetime import datetime
from typing import Optional, Dict, List, Any
from password_hasher import PasswordHasher, DatabaseConnection


class LoginRecords:
    """Manage login records"""
    
    def __init__(self):
        self.db = DatabaseConnection()
        self.hasher = PasswordHasher()
    
    def record_login(self, user_id: Optional[int], username: Optional[str], email: str, success: bool, ip_address: Optional[str] = None, failure_reason: Optional[str] = None) -> Dict[str, Any]:
        """
        Record a login attempt
        
        Args:
            user_id: User's ID from users table
            username: User's username
            email: User's email address
            success: Whether login was successful
            ip_address: User's IP address (optional)
            failure_reason: Reason for failed login (optional)
            
        Returns:
            dict: Login record result
        """
        if not self.db.connect():
            return {"success": False, "message": "Database connection failed"}
        
        try:
            query = """
                INSERT INTO login_records 
                (user_id, username, email, success, ip_address, login_date, failure_reason)
                VALUES (%s, %s, %s, %s, %s, %s, %s)
            """
            params = (user_id, username, email, success, ip_address, datetime.now(), failure_reason)
            
            result = self.db.execute_query(query, params)  # type: ignore
            
            if result and isinstance(result, dict) and 'last_id' in result:
                return {
                    "success": True,
                    "message": "Login recorded",
                    "record_id": result['last_id']
                }
            else:
                return {"success": False, "message": "Failed to record login"}
        
        except Exception as e:
            return {"success": False, "message": str(e)}
        finally:
            self.db.disconnect()
    
    def get_login_records(self, limit: int = 100) -> List[Dict[str, Any]]:
        """
        Get login records
        
        Args:
            limit: Maximum number of records to return
            
        Returns:
            list: Login records
        """
        if not self.db.connect():
            return []
        
        try:
            query = """
                SELECT lr.*, u.first_name, u.last_name 
                FROM login_records lr
                LEFT JOIN users u ON lr.user_id = u.code
                ORDER BY lr.login_date DESC
                LIMIT %s
            """
            result = self.db.execute_query(query, (limit,))  # type: ignore
            if result and isinstance(result, list):
                return result  # type: ignore
            return []
        except Exception as e:
            print(f"Error getting login records: {e}")
            return []
        finally:
            self.db.disconnect()
    
    def get_user_login_history(self, user_id: int, limit: int = 50) -> List[Dict[str, Any]]:
        """
        Get login history for a specific user
        
        Args:
            user_id: User's ID
            limit: Maximum number of records to return
            
        Returns:
            list: User's login history
        """
        if not self.db.connect():
            return []
        
        try:
            query = """
                SELECT * FROM login_records
                WHERE user_id = %s
                ORDER BY login_date DESC
                LIMIT %s
            """
            result = self.db.execute_query(query, (user_id, limit))  # type: ignore
            if result and isinstance(result, list):
                return result  # type: ignore
            return []
        except Exception as e:
            print(f"Error getting user login history: {e}")
            return []
        finally:
            self.db.disconnect()
    
    def get_failed_login_attempts(self, email: str, hours: int = 24) -> int:
        """
        Get failed login attempts for an email in the last N hours
        
        Args:
            email: User's email address
            hours: Number of hours to look back
            
        Returns:
            int: Number of failed attempts
        """
        if not self.db.connect():
            return 0
        
        try:
            query = """
                SELECT COUNT(*) as failed_count
                FROM login_records
                WHERE email = %s 
                AND success = 0
                AND login_date >= DATE_SUB(NOW(), INTERVAL %s HOUR)
            """
            result = self.db.execute_query(query, (email, hours))  # type: ignore
            if result and isinstance(result, list) and len(result) > 0:  # type: ignore
                row = result[0]  # type: ignore
                if isinstance(row, dict):
                    return int(row.get('failed_count', 0))  # type: ignore
            return 0
        except Exception as e:
            print(f"Error getting failed login attempts: {e}")
            return 0
        finally:
            self.db.disconnect()


class UserLogin:
    """User authentication with login record tracking"""
    
    def __init__(self):
        self.db = DatabaseConnection()
        self.hasher = PasswordHasher()
        self.records = LoginRecords()
    
    def login_user(self, email: str, password: str, ip_address: Optional[str] = None) -> Dict[str, Any]:
        """
        Authenticate user and record the login attempt
        
        Returns:
            dict: Login result
        """
        if not self.db.connect():
            return {"success": False, "message": "Database connection failed"}
        
        try:
            # Check for too many failed attempts
            failed_attempts = self.records.get_failed_login_attempts(email, hours=1)
            if failed_attempts >= 5:
                return {
                    "success": False,
                    "message": "Too many failed login attempts. Please try again later."
                }
            
            # Get user by email
            query = "SELECT * FROM users WHERE email_address = %s AND status = 'A'"
            result = self.db.execute_query(query, (email,))  # type: ignore
            
            if not result or not isinstance(result, list) or len(result) == 0:  # type: ignore
                # Record failed login
                self.records.record_login(
                    user_id=None,
                    username=None,
                    email=email,
                    success=False,
                    ip_address=ip_address,
                    failure_reason="User not found"
                )
                return {"success": False, "message": "Invalid email or password"}
            
            user = result[0]  # type: ignore
            if not isinstance(user, dict):
                return {"success": False, "message": "Invalid user data"}
            
            # Verify password
            password_hash = user.get('password', '')  # type: ignore
            if self.hasher.verify_password(password, str(password_hash)):  # type: ignore
                # Record successful login
                self.records.record_login(
                    user_id=int(user.get('code', 0)),  # type: ignore
                    username=str(user.get('username', '')),  # type: ignore
                    email=email,
                    success=True,
                    ip_address=ip_address
                )
                
                # Remove password from user data
                user_data = {k: v for k, v in user.items() if k != 'password'}  # type: ignore
                return {
                    "success": True,
                    "message": "Login successful",
                    "user": user_data
                }
            else:
                # Record failed login
                self.records.record_login(
                    user_id=int(user.get('code', 0)),  # type: ignore
                    username=str(user.get('username', '')),  # type: ignore
                    email=email,
                    success=False,
                    ip_address=ip_address,
                    failure_reason="Invalid password"
                )
                return {"success": False, "message": "Invalid email or password"}
        
        except Exception as e:
            return {"success": False, "message": str(e)}
        finally:
            self.db.disconnect()


def main():
    """Main function for command-line usage"""
    import sys
    
    if len(sys.argv) < 2:
        print("Usage:")
        print("  python login_records.py login <email> <password> [ip]")
        print("  python login_records.py get_logins [limit]")
        print("  python login_records.py get_user_history <user_id> [limit]")
        print("  python login_records.py get_failed_attempts <email> [hours]")
        sys.exit(1)
    
    command = sys.argv[1]
    auth = UserLogin()
    records = LoginRecords()
    
    if command == "login":
        if len(sys.argv) < 4:
            print("Error: Email and password required")
            sys.exit(1)
        ip = sys.argv[4] if len(sys.argv) > 4 else None
        result = auth.login_user(sys.argv[2], sys.argv[3], ip_address=ip)
        print(json.dumps(result))
    
    elif command == "get_logins":
        limit = int(sys.argv[2]) if len(sys.argv) > 2 else 100
        result = records.get_login_records(limit)
        print(json.dumps(result, default=str))
    
    elif command == "get_user_history":
        if len(sys.argv) < 3:
            print("Error: User ID required")
            sys.exit(1)
        limit = int(sys.argv[3]) if len(sys.argv) > 3 else 50
        result = records.get_user_login_history(int(sys.argv[2]), limit)
        print(json.dumps(result, default=str))
    
    elif command == "get_failed_attempts":
        if len(sys.argv) < 3:
            print("Error: Email required")
            sys.exit(1)
        hours = int(sys.argv[3]) if len(sys.argv) > 3 else 24
        result = records.get_failed_login_attempts(sys.argv[2], hours)
        print(json.dumps({"failed_attempts": result}))
    
    else:
        print(f"Unknown command: {command}")
        sys.exit(1)


if __name__ == "__main__":
    main()

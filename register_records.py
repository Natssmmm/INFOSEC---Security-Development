"""
Register Record Management
Tracks user registration activities
"""

import json
from datetime import datetime
from typing import Optional, Dict, List, Any
from password_hasher import PasswordHasher, DatabaseConnection


class RegisterRecords:
    """Manage registration records"""
    
    def __init__(self):
        self.db = DatabaseConnection()
        self.hasher = PasswordHasher()
    
    def record_registration(self, user_id: int, username: str, email: str, ip_address: Optional[str] = None) -> Dict[str, Any]:
        """
        Record a new user registration
        
        Args:
            user_id: User's ID from users table
            username: User's username
            email: User's email address
            ip_address: User's IP address (optional)
            
        Returns:
            dict: Registration record result
        """
        if not self.db.connect():
            return {"success": False, "message": "Database connection failed"}
        
        try:
            query = """
                INSERT INTO registration_records 
                (user_id, username, email, ip_address, registration_date)
                VALUES (%s, %s, %s, %s, %s)
            """
            params = (user_id, username, email, ip_address, datetime.now())
            
            last_id = self.db.execute_query(query, params)  # type: ignore
            
            if last_id:
                return {
                    "success": True,
                    "message": "Registration recorded",
                    "record_id": last_id
                }
            else:
                return {"success": False, "message": "Failed to record registration"}
        
        except Exception as e:
            return {"success": False, "message": str(e)}
        finally:
            self.db.disconnect()
    
    def get_registration_records(self, limit: int = 100) -> List[Dict[str, Any]]:
        """
        Get registration records
        
        Args:
            limit: Maximum number of records to return
            
        Returns:
            list: Registration records
        """
        if not self.db.connect():
            return []
        
        try:
            query = """
                SELECT rr.*, u.first_name, u.last_name 
                FROM registration_records rr
                LEFT JOIN users u ON rr.user_id = u.code
                ORDER BY rr.registration_date DESC
                LIMIT %s
            """
            result = self.db.execute_query(query, (limit,))  # type: ignore
            if result and isinstance(result, list):
                return result  # type: ignore
            return []
        except Exception as e:
            print(f"Error getting registration records: {e}")
            return []
        finally:
            self.db.disconnect()


class UserRegistration:
    """User registration with record tracking"""
    
    def __init__(self):
        self.db = DatabaseConnection()
        self.hasher = PasswordHasher()
        self.records = RegisterRecords()
    
    def register_user(self, first_name: str, middle_name: str, last_name: str, username: str,
                     password: str, email_address: str, mobile_no: str, ip_address: Optional[str] = None) -> Dict[str, Any]:
        """
        Register a new user and record the registration
        
        Returns:
            dict: Registration result
        """
        if not self.db.connect():
            return {"success": False, "message": "Database connection failed"}
        
        try:
            # Hash the password
            hashed_password = self.hasher.hash_password(password)
            
            # Insert user
            query = """
                INSERT INTO users (first_name, middle_name, last_name, username,
                                 password, email_address, mobile_no, status)
                VALUES (%s, %s, %s, %s, %s, %s, %s, 'A')
            """
            params = (first_name, middle_name, last_name, username,
                     hashed_password, email_address, mobile_no)
            
            last_id = self.db.execute_query(query, params)  # type: ignore
            
            if last_id:
                # Record the registration
                self.records.record_registration(
                    user_id=last_id,
                    username=username,
                    email=email_address,
                    ip_address=ip_address
                )
                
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


def main():
    """Main function for command-line usage"""
    import sys
    
    if len(sys.argv) < 2:
        print("Usage:")
        print("  python register_records.py register <first_name> <middle_name> <last_name> <username> <password> <email> <mobile> [ip]")
        print("  python register_records.py get_registrations [limit]")
        sys.exit(1)
    
    command = sys.argv[1]
    auth = UserRegistration()
    records = RegisterRecords()
    
    if command == "register":
        if len(sys.argv) < 9:
            print("Error: All user fields required")
            sys.exit(1)
        ip = sys.argv[9] if len(sys.argv) > 9 else None
        result = auth.register_user(
            first_name=sys.argv[2],
            middle_name=sys.argv[3],
            last_name=sys.argv[4],
            username=sys.argv[5],
            password=sys.argv[6],
            email_address=sys.argv[7],
            mobile_no=sys.argv[8],
            ip_address=ip
        )
        print(json.dumps(result))
    
    elif command == "get_registrations":
        limit = int(sys.argv[2]) if len(sys.argv) > 2 else 100
        result = records.get_registration_records(limit)
        print(json.dumps(result, default=str))
    
    else:
        print(f"Unknown command: {command}")
        sys.exit(1)


if __name__ == "__main__":
    main()

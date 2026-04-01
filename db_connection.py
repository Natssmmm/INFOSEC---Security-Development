"""
Python MySQL Database Connection Module
Provides database connection and query execution functionality
"""

import mysql.connector
from mysql.connector import Error, pooling
import json
import os
from typing import Optional, Dict, List, Any, Tuple


class DatabaseConfig:
    """Database configuration settings"""
    
    def __init__(self, host: str = 'localhost', database: str = 'G1', user: str = 'root', password: str = '',
                 port: int = 3306, pool_name: str = 'mypool', pool_size: int = 5):
        self.host = host
        self.database = database
        self.user = user
        self.password = password
        self.port = port
        self.pool_name = pool_name
        self.pool_size = pool_size
    
    @classmethod
    def from_env(cls):
        """Create config from environment variables"""
        return cls(
            host=os.getenv('DB_HOST', 'localhost'),
            database=os.getenv('DB_NAME', 'G1'),
            user=os.getenv('DB_USER', 'root'),
            password=os.getenv('DB_PASSWORD', ''),
            port=int(os.getenv('DB_PORT', 3306))
        )
    
    @classmethod
    def from_json(cls, config_file: str = 'config/db_config.json'):
        """Create config from JSON file"""
        try:
            with open(config_file, 'r') as f:
                config = json.load(f)
            return cls(**config)
        except FileNotFoundError:
            print(f"Config file {config_file} not found, using defaults")
            return cls()
        except Exception as e:
            print(f"Error loading config: {e}, using defaults")
            return cls()


class DatabaseConnection:
    """MySQL database connection handler with connection pooling"""
    
    _connection_pool = None
    
    def __init__(self, config: Optional[DatabaseConfig] = None):
        self.config = config or DatabaseConfig()
        self.connection = None
        self._init_pool()
    
    def _init_pool(self):
        """Initialize connection pool if not already initialized"""
        if DatabaseConnection._connection_pool is None:
            try:
                DatabaseConnection._connection_pool = pooling.MySQLConnectionPool(
                    pool_name=self.config.pool_name,
                    pool_size=self.config.pool_size,
                    pool_reset_session=True,
                    host=self.config.host,
                    database=self.config.database,
                    user=self.config.user,
                    password=self.config.password,
                    port=self.config.port
                )
                print(f"Connection pool '{self.config.pool_name}' created successfully")
            except Error as e:
                print(f"Error creating connection pool: {e}")
                DatabaseConnection._connection_pool = None
    
    def connect(self) -> bool:
        """Get connection from pool"""
        try:
            if DatabaseConnection._connection_pool:
                self.connection = DatabaseConnection._connection_pool.get_connection()
            else:
                # Fallback to direct connection
                self.connection = mysql.connector.connect(
                    host=self.config.host,
                    database=self.config.database,
                    user=self.config.user,
                    password=self.config.password,
                    port=self.config.port
                )
            
            if self.connection.is_connected():
                return True
            return False
        except Error as e:
            print(f"Error connecting to MySQL: {e}")
            return False
    
    def disconnect(self):
        """Return connection to pool or close it"""
        if self.connection and self.connection.is_connected():
            if DatabaseConnection._connection_pool:
                self.connection.close()  # Returns to pool
            else:
                self.connection.close()
            self.connection = None
    
    def execute_query(self, query: str, params: Optional[Tuple[Any, ...]] = None) -> Any:
        """
        Execute a query and return results
        
        Args:
            query: SQL query string
            params: Query parameters tuple
            
        Returns:
            For SELECT: List of dictionaries
            For INSERT/UPDATE/DELETE: Last inserted row ID or affected rows
        """
        if not self.connection or not self.connection.is_connected():
            if not self.connect():
                return None
        
        try:
            cursor = self.connection.cursor(dictionary=True)  # type: ignore
            cursor.execute(query, params or ())  # type: ignore
            
            query_type = query.strip().upper().split()[0]
            
            if query_type == 'SELECT':
                result = cursor.fetchall()
                cursor.close()
                return result
            else:
                self.connection.commit()  # type: ignore
                last_id = cursor.lastrowid
                affected_rows = cursor.rowcount
                cursor.close()
                return {
                    'last_id': last_id,
                    'affected_rows': affected_rows
                }
        except Error as e:
            print(f"Error executing query: {e}")
            if self.connection:
                self.connection.rollback()
            return None
    
    def execute_many(self, query: str, params_list: List[Tuple[Any, ...]]) -> Optional[Dict[str, Any]]:
        """Execute multiple queries with different parameters"""
        if not self.connection or not self.connection.is_connected():
            if not self.connect():
                return None
        
        try:
            cursor = self.connection.cursor()  # type: ignore
            cursor.executemany(query, params_list)  # type: ignore
            self.connection.commit()  # type: ignore
            affected_rows = cursor.rowcount
            cursor.close()
            return {'affected_rows': affected_rows}
        except Error as e:
            print(f"Error executing batch query: {e}")
            if self.connection:
                self.connection.rollback()
            return None
    
    def begin_transaction(self):
        """Start a transaction"""
        if self.connection and self.connection.is_connected():
            self.connection.start_transaction()
    
    def commit(self):
        """Commit current transaction"""
        if self.connection and self.connection.is_connected():
            self.connection.commit()
    
    def rollback(self):
        """Rollback current transaction"""
        if self.connection and self.connection.is_connected():
            self.connection.rollback()
    
    def is_connected(self) -> bool:
        """Check if connection is active"""
        return self.connection is not None and self.connection.is_connected()


class DatabaseManager:
    """High-level database operations manager"""
    
    def __init__(self, config: Optional[DatabaseConfig] = None):
        self.db = DatabaseConnection(config)
    
    def get_all(self, table: str, columns: str = '*', 
                where: Optional[str] = None, order_by: Optional[str] = None, 
                limit: Optional[int] = None) -> List[Dict[str, Any]]:
        """
        Get all records from a table
        
        Args:
            table: Table name
            columns: Columns to select (default: *)
            where: WHERE clause
            order_by: ORDER BY clause
            limit: LIMIT value
            
        Returns:
            List of records as dictionaries
        """
        query = f"SELECT {columns} FROM {table}"
        
        if where:
            query += f" WHERE {where}"
        if order_by:
            query += f" ORDER BY {order_by}"
        if limit:
            query += f" LIMIT {limit}"
        
        result = self.db.execute_query(query)
        return result if result else []
    
    def get_one(self, table: str, columns: str = '*', 
                where: Optional[str] = None) -> Optional[Dict[str, Any]]:
        """Get single record from a table"""
        result = self.get_all(table, columns, where, limit=1)
        return result[0] if result else None
    
    def insert(self, table: str, data: Dict[str, Any]) -> Optional[int]:
        """
        Insert a record into a table
        
        Args:
            table: Table name
            data: Dictionary of column:value pairs
            
        Returns:
            Last inserted ID or None on failure
        """
        columns = ', '.join(data.keys())
        placeholders = ', '.join(['%s'] * len(data))
        query = f"INSERT INTO {table} ({columns}) VALUES ({placeholders})"
        
        result = self.db.execute_query(query, tuple(data.values()))
        return result['last_id'] if result else None
    
    def update(self, table: str, data: Dict[str, Any], where: str, 
               where_params: Optional[Tuple[Any, ...]] = None) -> int:
        """
        Update records in a table
        
        Args:
            table: Table name
            data: Dictionary of column:value pairs to update
            where: WHERE clause
            where_params: Parameters for WHERE clause
            
        Returns:
            Number of affected rows
        """
        set_clause = ', '.join([f"{k} = %s" for k in data.keys()])
        query = f"UPDATE {table} SET {set_clause} WHERE {where}"
        
        params = tuple(data.values())
        if where_params:
            params += where_params
        
        result = self.db.execute_query(query, params)
        return result['affected_rows'] if result else 0
    
    def delete(self, table: str, where: str, params: Optional[Tuple[Any, ...]] = None) -> int:
        """
        Delete records from a table
        
        Args:
            table: Table name
            where: WHERE clause
            params: Parameters for WHERE clause
            
        Returns:
            Number of affected rows
        """
        query = f"DELETE FROM {table} WHERE {where}"
        result = self.db.execute_query(query, params)
        return result['affected_rows'] if result else 0
    
    def count(self, table: str, where: Optional[str] = None) -> int:
        """Count records in a table"""
        query = f"SELECT COUNT(*) as count FROM {table}"
        if where:
            query += f" WHERE {where}"
        
        result = self.db.execute_query(query)
        return result[0]['count'] if result else 0
    
    def exists(self, table: str, where: str, params: Optional[Tuple[Any, ...]] = None) -> bool:
        """Check if record exists"""
        return self.count(table, where) > 0


def test_connection():
    """Test database connection"""
    print("Testing database connection...")
    
    db = DatabaseConnection()
    
    if db.connect():
        print("✓ Connection successful!")
        
        # Test query
        result = db.execute_query("SELECT COUNT(*) as user_count FROM users")
        if result:
            print(f"✓ Query successful! User count: {result[0]['user_count']}")
        
        db.disconnect()
        print("✓ Connection closed successfully")
        return True
    else:
        print("✗ Connection failed!")
        return False


if __name__ == "__main__":
    import sys
    
    if len(sys.argv) > 1 and sys.argv[1] == 'test':
        test_connection()
    else:
        print("Database Connection Module")
        print("Usage:")
        print("  python db_connection.py test    - Test database connection")
        print("\nImport this module to use DatabaseConnection or DatabaseManager classes")

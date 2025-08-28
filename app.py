from flask import Flask
from flask_mysqldb import MySQL
from flask import session, redirect, url_for, request, render_template, jsonify
import MySQLdb.cursors
import re

app = Flask(__name__)
app.secret_key = 'your_secret_key'

# MySQL configuration
app.config['MYSQL_HOST'] = 'localhost'
app.config['MYSQL_USER'] = 'root'
app.config['MYSQL_PASSWORD'] = ''
app.config['MYSQL_DB'] = 'skillswap'

mysql = MySQL(app)

# Home route
@app.route('/')
def home():
    return render_template('index.html')

# Registration route
@app.route('/register', methods=['GET', 'POST'])
def register():
    if request.method == 'POST':
        username = request.form['username']
        email = request.form['email']
        password = request.form['password']
        from werkzeug.security import generate_password_hash
        hashed_password = generate_password_hash(password)
        cursor = mysql.connection.cursor()
        try:
            cursor.execute("INSERT INTO users (username, email, password) VALUES (%s, %s, %s)", (username, email, hashed_password))
            mysql.connection.commit()
            session['user_id'] = cursor.lastrowid
            return redirect(url_for('profile'))
        except Exception as e:
            return f"Error: {e}"
    return render_template('register.html')

# Login route
@app.route('/login', methods=['GET', 'POST'])
def login():
    if request.method == 'POST':
        email = request.form['email']
        password = request.form['password']
        cursor = mysql.connection.cursor(MySQLdb.cursors.DictCursor)
        cursor.execute("SELECT id, password FROM users WHERE email=%s", (email,))
        user = cursor.fetchone()
        if user:
            from werkzeug.security import check_password_hash
            if check_password_hash(user['password'], password):
                session['user_id'] = user['id']
                return redirect(url_for('profile'))
            else:
                return "Invalid password."
        else:
            return "No user found."
    return render_template('login.html')

# Profile route
@app.route('/profile', methods=['GET', 'POST'])
def profile():
    if 'user_id' not in session:
        return redirect(url_for('login'))
    user_id = session['user_id']
    cursor = mysql.connection.cursor(MySQLdb.cursors.DictCursor)
    cursor.execute("SELECT username FROM users WHERE id=%s", (user_id,))
    user = cursor.fetchone()
    username = user['username'] if user else 'User'

    # AJAX add skill
    if request.method == 'POST' and request.form.get('ajax_add_skill'):
        type_ = request.form['type']
        skill_name = request.form['skill_name']
        description = request.form['description']
        try:
            cursor.execute("INSERT INTO skills (user_id, type, skill_name, description) VALUES (%s, %s, %s, %s)", (user_id, type_, skill_name, description))
            mysql.connection.commit()
            return jsonify({'status': 'success'})
        except Exception as e:
            return jsonify({'status': 'error', 'message': str(e)})

    # Edit skill
    if request.method == 'POST' and request.form.get('edit_skill'):
        skill_id = request.form['skill_id']
        skill_name = request.form['skill_name']
        description = request.form['description']
        try:
            cursor.execute("UPDATE skills SET skill_name = %s, description = %s WHERE id = %s AND user_id = %s", (skill_name, description, skill_id, user_id))
            mysql.connection.commit()
        except Exception as e:
            return f"Error: {e}"

    # Delete skill
    if request.method == 'POST' and request.form.get('delete_skill'):
        skill_id = request.form['skill_id']
        try:
            cursor.execute("DELETE FROM skills WHERE id = %s AND user_id = %s", (skill_id, user_id))
            mysql.connection.commit()
        except Exception as e:
            return f"Error: {e}"

    # Fetch user's skills
    cursor.execute("SELECT * FROM skills WHERE user_id=%s AND type='teach'", (user_id,))
    teach_skills = cursor.fetchall()
    cursor.execute("SELECT * FROM skills WHERE user_id=%s AND type='learn'", (user_id,))
    learn_skills = cursor.fetchall()
    return render_template('profile.html', username=username, teach_skills=teach_skills, learn_skills=learn_skills)

# Exchanges route
@app.route('/exchanges', methods=['GET', 'POST'])
def exchanges():
    if 'user_id' not in session:
        return redirect(url_for('login'))
    user_id = session['user_id']
    cursor = mysql.connection.cursor(MySQLdb.cursors.DictCursor)
    # Handle accept/reject
    if request.method == 'POST' and 'action' in request.form:
        exchange_id = request.form['exchange_id']
        action = request.form['action']
        status = 'accepted' if action == 'accept' else 'rejected'
        cursor.execute("UPDATE exchanges SET status=%s WHERE id=%s AND recipient_id=%s", (status, exchange_id, user_id))
        mysql.connection.commit()
    # Fetch pending exchanges
    cursor.execute("""
        SELECT e.id, e.requester_id, e.requester_skill_id, e.recipient_skill_id, u.username,
               rs.skill_name AS requester_skill, rs.description AS requester_skill_desc,
               ts.skill_name AS recipient_skill, ts.description AS recipient_skill_desc
        FROM exchanges e
        JOIN users u ON e.requester_id = u.id
        JOIN skills rs ON e.requester_skill_id = rs.id
        JOIN skills ts ON e.recipient_skill_id = ts.id
        WHERE e.recipient_id = %s AND e.status = 'pending'
    """, (user_id,))
    exchanges = cursor.fetchall()
    return render_template('exchanges.html', exchanges=exchanges)

# Messages route
@app.route('/messages', methods=['GET', 'POST'])
def messages():
    if 'user_id' not in session:
        return redirect(url_for('login'))
    user_id = session['user_id']
    cursor = mysql.connection.cursor(MySQLdb.cursors.DictCursor)
    # Handle sending message
    if request.method == 'POST' and 'send_message' in request.form:
        exchange_id = request.form['exchange_id']
        message = request.form['message']
        cursor.execute("INSERT INTO messages (exchange_id, sender_id, message) VALUES (%s, %s, %s)", (exchange_id, user_id, message))
        mysql.connection.commit()
    # Fetch accepted exchanges for user
    cursor.execute("""
        SELECT e.id, u1.username AS requester_username, u2.username AS recipient_username,
               rs.skill_name AS requester_skill, ts.skill_name AS recipient_skill,
               CASE WHEN e.requester_id = %s THEN u2.username ELSE u1.username END AS partner_username
        FROM exchanges e
        JOIN users u1 ON e.requester_id = u1.id
        JOIN users u2 ON e.recipient_id = u2.id
        JOIN skills rs ON e.requester_skill_id = rs.id
        JOIN skills ts ON e.recipient_skill_id = ts.id
        WHERE (e.requester_id = %s OR e.recipient_id = %s) AND e.status = 'accepted'
    """, (user_id, user_id, user_id))
    exchanges = cursor.fetchall()
    # Fetch messages for selected exchange
    selected_exchange_id = request.args.get('exchange_id', type=int)
    messages_list = []
    if selected_exchange_id:
        cursor.execute("SELECT m.*, u.username FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.exchange_id = %s ORDER BY m.sent_at ASC", (selected_exchange_id,))
        messages_list = cursor.fetchall()
    return render_template('messages.html', exchanges=exchanges, messages=messages_list, selected_exchange_id=selected_exchange_id)

# Search route
@app.route('/search')
def search():
    search_term = request.args.get('q', '')
    skill_type = request.args.get('type', '')
    cursor = mysql.connection.cursor(MySQLdb.cursors.DictCursor)
    results = []
    if search_term:
        sql = "SELECT u.username, s.skill_name, s.description, s.type, s.id as skill_id, u.id as user_id FROM skills s JOIN users u ON s.user_id = u.id WHERE (s.skill_name LIKE %s OR s.description LIKE %s)"
        params = [f"%{search_term}%", f"%{search_term}%"]
        if skill_type:
            sql += " AND s.type = %s"
            params.append(skill_type)
        cursor.execute(sql, params)
        results = cursor.fetchall()
    # Fetch user's teach skills for dropdown (if logged in)
    user_skills = []
    if 'user_id' in session:
        user_id = session['user_id']
        cursor.execute("SELECT id, skill_name FROM skills WHERE user_id = %s AND type = 'teach'", (user_id,))
        user_skills = cursor.fetchall()
    # Handle autocomplete AJAX
    if 'term' in request.args:
        term = f"%{request.args.get('term')}%"
        cursor.execute("SELECT DISTINCT skill_name FROM skills WHERE skill_name LIKE %s", (term,))
        skills = [row['skill_name'] for row in cursor.fetchall()]
        return jsonify(skills)
    return render_template('search.html', results=results, user_skills=user_skills, search_term=search_term, skill_type=skill_type)

# View user route
@app.route('/user/<int:user_id>', methods=['GET', 'POST'])
def view_user(user_id):
    cursor = mysql.connection.cursor(MySQLdb.cursors.DictCursor)
    cursor.execute("SELECT username FROM users WHERE id = %s", (user_id,))
    user = cursor.fetchone()
    username = user['username'] if user else ''
    # Handle rating submission
    if request.method == 'POST' and 'submit_rating' in request.form and 'user_id' in session:
        rater_id = session['user_id']
        exchange_id = request.form['exchange_id']
        rating = request.form['rating']
        review = request.form['review']
        cursor.execute("INSERT INTO ratings (exchange_id, rater_id, rated_user_id, rating, review) VALUES (%s, %s, %s, %s, %s)", (exchange_id, rater_id, user_id, rating, review))
        mysql.connection.commit()
    # Fetch user's skills
    cursor.execute("SELECT * FROM skills WHERE user_id = %s AND type = 'teach'", (user_id,))
    teach_skills = cursor.fetchall()
    cursor.execute("SELECT * FROM skills WHERE user_id = %s AND type = 'learn'", (user_id,))
    learn_skills = cursor.fetchall()
    return render_template('view_user.html', username=username, teach_skills=teach_skills, learn_skills=learn_skills, user_id=user_id)

# Check username route
@app.route('/check_username')
def check_username():
    username = request.args.get('username')
    cursor = mysql.connection.cursor()
    cursor.execute("SELECT id FROM users WHERE username = %s", (username,))
    taken = cursor.fetchone() is not None
    return 'taken' if taken else 'available'

# Request exchange route
@app.route('/request_exchange', methods=['POST'])
def request_exchange():
    if 'user_id' not in session:
        return redirect(url_for('login'))
    requester_id = session['user_id']
    recipient_id = request.form['recipient_id']
    requester_skill_id = request.form['requester_skill_id']
    recipient_skill_id = request.form['recipient_skill_id']
    cursor = mysql.connection.cursor()
    cursor.execute("INSERT INTO exchanges (requester_id, recipient_id, requester_skill_id, recipient_skill_id) VALUES (%s, %s, %s, %s)", (requester_id, recipient_id, requester_skill_id, recipient_skill_id))
    mysql.connection.commit()
    return redirect(url_for('search'))

# Logout route
@app.route('/logout')
def logout():
    session.clear()
    return redirect(url_for('home'))

# More routes will be added for each feature

if __name__ == '__main__':
    app.run(debug=True)

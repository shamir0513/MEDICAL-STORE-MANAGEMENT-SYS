import tkinter as tk
from tkinter import ttk, messagebox, simpledialog, font as tkfont
import sqlite3
import hashlib
import os
from datetime import datetime

# ══════════════════════════════════════════════════════════════
#  COLOUR TOKENS
# ══════════════════════════════════════════════════════════════
C = {
    "bg_root":    "#08080F",
    "bg_sidebar": "#0E0E1A",
    "bg_card":    "#12121E",
    "bg_input":   "#000000",
    "bg_table":   "#0C0C18",
    "bg_row_alt": "#111125",
    "border":     "#1E1E38",
    "border_hi":  "#3030AA",
    "teal":       "#00C9A7",
    "teal_dim":   "#008B72",
    "blue":       "#3D8EFF",
    "blue_dim":   "#1A5ECC",
    "red":        "#FF3D5A",
    "red_dim":    "#AA1A30",
    "amber":      "#FFB830",
    "amber_dim":  "#CC7800",
    "green":      "#00E676",
    "green_dim":  "#00882A",
    "violet":     "#9D6FFF",
    "violet_dim": "#5A3ACC",
    "text_hi":    "#EEEEFF",
    "text_mid":   "#7878AA",
    "text_dim":   "#35355A",
    "receipt_bg": "#000000",
    "receipt_fg": "#00E676",
}

# ══════════════════════════════════════════════════════════════
#  FONT SETUP
# ══════════════════════════════════════════════════════════════
def _best_font(families, size, weight="normal"):
    available = set(tkfont.families())
    for fam in families:
        if fam in available:
            return (fam, size, weight)
    return (families[-1], size, weight)

def _init_fonts():
    global FNT
    FNT = {
        "brand":   _best_font(["Palatino Linotype","Book Antiqua","Georgia"], 15, "bold"),
        "brand_xl":_best_font(["Palatino Linotype","Book Antiqua","Georgia"], 26, "bold"),
        "heading": _best_font(["Palatino Linotype","Book Antiqua","Georgia"], 13, "bold"),
        "label":   _best_font(["Lucida Console","Consolas","Courier New"], 8,  "bold"),
        "body":    _best_font(["Lucida Console","Consolas","Courier New"], 10),
        "input":   _best_font(["Lucida Console","Consolas","Courier New"], 11),
        "btn":     _best_font(["Lucida Console","Consolas","Courier New"], 10, "bold"),
        "badge":   _best_font(["Palatino Linotype","Book Antiqua","Georgia"], 18, "bold"),
        "receipt": _best_font(["Lucida Console","Courier New","monospace"], 10),
        "tiny":    _best_font(["Lucida Console","Consolas","Courier New"], 8),
        "login_h": _best_font(["Palatino Linotype","Book Antiqua","Georgia"], 20, "bold"),
        "login_b": _best_font(["Lucida Console","Consolas","Courier New"], 11),
    }

# ══════════════════════════════════════════════════════════════
#  DATABASE — medicines + users
# ══════════════════════════════════════════════════════════════
conn   = sqlite3.connect("medical_store.db")
cursor = conn.cursor()

cursor.execute("""
CREATE TABLE IF NOT EXISTS medicines (
    med_id TEXT PRIMARY KEY,
    name TEXT, price REAL, quantity INTEGER, expiry TEXT
)""")

cursor.execute("""
CREATE TABLE IF NOT EXISTS users (
    username   TEXT PRIMARY KEY,
    password   TEXT NOT NULL,
    role       TEXT NOT NULL DEFAULT 'pharmacist',
    created_at TEXT NOT NULL
)""")
cursor.execute("""
CREATE TABLE IF NOT EXISTS bills (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer TEXT,
    total REAL,
    date TEXT,
    details TEXT
)
""")

conn.commit()

# Seed a default admin if none exists
def _seed_admin():
    cursor.execute("SELECT COUNT(*) FROM users WHERE role='admin'")
    if cursor.fetchone()[0] == 0:
        cursor.execute(
            "INSERT INTO users VALUES (?,?,?,?)",
            ("admin", _hash("admin123"), "admin",
             datetime.now().strftime("%Y-%m-%d %H:%M:%S"))
        )
        conn.commit()

def _hash(pw: str) -> str:
    return hashlib.sha256(pw.encode()).hexdigest()
cursor.execute("""
CREATE TABLE IF NOT EXISTS sales (
    customer TEXT,
    medicine TEXT,
    quantity INTEGER,
    total REAL,
    time TEXT
)
""")
conn.commit()
# ══════════════════════════════════════════════════════════════
#  SESSION STATE
# ══════════════════════════════════════════════════════════════
SESSION = {"username": None, "role": None}
cart = []

# ══════════════════════════════════════════════════════════════
#  HELPER WIDGETS
# ══════════════════════════════════════════════════════════════
def _lighten(h, f):
    h = h.lstrip("#")
    r,g,b = int(h[0:2],16), int(h[2:4],16), int(h[4:6],16)
    r = min(255, int(r+(255-r)*f))
    g = min(255, int(g+(255-g)*f))
    b = min(255, int(b+(255-b)*f))
    return f"#{r:02x}{g:02x}{b:02x}"

BTN_W = 18

def _rounded_btn(parent, text, bg, command, fg="#FFFFFF",
                 padx=10, pady=9, width=BTN_W):
    btn = tk.Button(
        parent, text=text, bg=bg, fg=fg,
        activebackground=_lighten(bg, 0.22), activeforeground=fg,
        relief="flat", bd=0, font=FNT["btn"],
        padx=padx, pady=pady, cursor="hand2",
        width=width, command=command,
        highlightthickness=1,
        highlightbackground=_lighten(bg, 0.35),
        highlightcolor=_lighten(bg, 0.5),
    )
    btn.bind("<Enter>", lambda e: btn.config(bg=_lighten(bg, 0.22)))
    btn.bind("<Leave>", lambda e: btn.config(bg=bg))
    return btn

def _dark_entry(parent, width=22, state="normal", show=""):
    return tk.Entry(
        parent, font=FNT["input"],
        bg=C["bg_input"], fg=C["text_hi"],
        insertbackground=C["teal"],
        selectbackground=C["teal_dim"],
        selectforeground=C["text_hi"],
        disabledbackground=C["bg_input"],
        disabledforeground=C["text_mid"],
        readonlybackground=C["bg_input"],
        relief="flat", bd=0, width=width, state=state, show=show,
        highlightthickness=1,
        highlightbackground=C["border"],
        highlightcolor=C["teal"],
    )

def _flbl(parent, text):
    return tk.Label(parent, text=text, font=FNT["label"],
                    fg=C["text_mid"], bg=parent.cget("bg"))

def _sep(parent):
    return tk.Frame(parent, bg=C["border"], height=1)

def _section_head(parent, icon, text):
    f = tk.Frame(parent, bg=parent.cget("bg"))
    tk.Label(f, text=f"{icon}  {text}", font=FNT["heading"],
             fg=C["text_hi"], bg=f.cget("bg")).pack(side="left")
    tk.Frame(f, bg=C["border"], height=1).pack(
        side="left", fill="x", expand=True, padx=(10, 0), pady=9)
    return f

def _inp_block(parent, label_text, width=22, state="normal", show=""):
    f = tk.Frame(parent, bg=parent.cget("bg"))
    _flbl(f, label_text).pack(anchor="w", pady=(0, 4))
    e = _dark_entry(f, width=width, state=state, show=show)
    e.pack(ipady=8, fill="x")
    return f, e

# ══════════════════════════════════════════════════════════════
#  SCROLLABLE FRAME
# ══════════════════════════════════════════════════════════════
class ScrollableFrame(tk.Frame):
    def __init__(self, master, bg, **kw):
        super().__init__(master, bg=bg, **kw)
        self._canvas = tk.Canvas(self, bg=bg, bd=0,
                                 highlightthickness=0, yscrollincrement=4)
        vbar = ttk.Scrollbar(self, orient="vertical", command=self._canvas.yview)
        self._canvas.configure(yscrollcommand=vbar.set)
        vbar.pack(side="right", fill="y")
        self._canvas.pack(side="left", fill="both", expand=True)
        self.inner = tk.Frame(self._canvas, bg=bg)
        self._win_id = self._canvas.create_window((0, 0), window=self.inner, anchor="nw")
        self.inner.bind("<Configure>", self._on_inner)
        self._canvas.bind("<Configure>", self._on_canvas)
        self._canvas.bind("<Enter>", self._bind_scroll)
        self._canvas.bind("<Leave>", self._unbind_scroll)
        self.inner.bind("<Enter>",   self._bind_scroll)
        self.inner.bind("<Leave>",   self._unbind_scroll)

    def _bind_scroll(self, _e):
        self._canvas.bind_all("<MouseWheel>", self._wheel_win)
        self._canvas.bind_all("<Button-4>",   self._wheel_up)
        self._canvas.bind_all("<Button-5>",   self._wheel_dn)

    def _unbind_scroll(self, _e):
        self._canvas.unbind_all("<MouseWheel>")
        self._canvas.unbind_all("<Button-4>")
        self._canvas.unbind_all("<Button-5>")

    def _on_inner(self, _e):
        self._canvas.configure(scrollregion=self._canvas.bbox("all"))
    def _on_canvas(self, e):
        self._canvas.itemconfig(self._win_id, width=e.width)
    def _wheel_win(self, e):
        self._canvas.yview_scroll(int(-1*(e.delta/120)), "units")
    def _wheel_up(self, _e):
        self._canvas.yview_scroll(-3, "units")
    def _wheel_dn(self, _e):
        self._canvas.yview_scroll(3, "units")

# ══════════════════════════════════════════════════════════════
#  ROOT
# ══════════════════════════════════════════════════════════════
root = tk.Tk()
root.title("MedStore Pro")
root.geometry("1180x840")
root.configure(bg=C["bg_root"])
root.resizable(True, True)

_init_fonts()
_seed_admin()

v_price      = tk.StringVar(value="₹  0.00")
v_stock      = tk.StringVar(value="—")
v_total      = tk.StringVar(value="₹  0.00")
v_items      = tk.StringVar(value="0")
v_units      = tk.StringVar(value="0")
v_logged_user= tk.StringVar(value="")
_price_raw   = tk.StringVar(value="0")
_stock_raw   = tk.StringVar(value="0")

# ══════════════════════════════════════════════════════════════
#  TTK STYLES
# ══════════════════════════════════════════════════════════════
S = ttk.Style()
S.theme_use("default")
S.configure("MS.Treeview",
            background=C["bg_table"], foreground=C["text_hi"],
            fieldbackground=C["bg_table"], rowheight=36,
            font=FNT["body"], borderwidth=0, relief="flat")
S.configure("MS.Treeview.Heading",
            background=C["bg_card"], foreground=C["teal"],
            font=FNT["label"], relief="flat", borderwidth=0)
S.map("MS.Treeview",
      background=[("selected", C["teal_dim"])],
      foreground=[("selected", C["text_hi"])])
S.configure("Vertical.TScrollbar",
            troughcolor=C["bg_card"], background=C["border_hi"],
            borderwidth=0, relief="flat")

# ══════════════════════════════════════════════════════════════
#  FORWARD DECLARATIONS (widgets referenced before build)
# ══════════════════════════════════════════════════════════════
flash_lbl        = None
tree             = None
med_id_entry     = None
name_entry       = None
price_entry      = None
qty_entry        = None
expiry_entry     = None
bill_med_entry   = None
bill_qty_entry   = None
customer_entry   = None
bill_text        = None
main_frame       = None
login_frame      = None
topbar_user_lbl  = None
_inv_buttons     = []   # (widget, admin_only) pairs — toggled on role

# ══════════════════════════════════════════════════════════════
#  LOGIC — INVENTORY & BILLING
# ══════════════════════════════════════════════════════════════
def _flash(msg, color=None):
    if flash_lbl:
        flash_lbl.config(text=f"  {msg}", fg=color or C["text_mid"])
        root.after(4000, lambda: flash_lbl.config(text=""))

def _update_summary():
    cursor.execute("SELECT COUNT(*), COALESCE(SUM(quantity),0) FROM medicines")
    r = cursor.fetchone()
    v_items.set(str(r[0]))
    v_units.set(str(r[1]))

def view_medicines():
    for r in tree.get_children():
        tree.delete(r)
    cursor.execute("SELECT * FROM medicines ORDER BY name")
    for i, row in enumerate(cursor.fetchall()):
        tree.insert("", tk.END, values=row,
                    tags=("even" if i % 2 == 0 else "odd",))
    _update_summary()

def add_medicine():
    if SESSION["role"] != "admin":
        _flash("⛔  Admin only: Add Medicine.", C["red"]); return
    try:
        cursor.execute("INSERT INTO medicines VALUES (?,?,?,?,?)", (
            med_id_entry.get().strip(), name_entry.get().strip(),
            float(price_entry.get()), int(qty_entry.get()),
            expiry_entry.get().strip()))
        conn.commit()
        _flash("Medicine added successfully.", C["green"])
        for e in (med_id_entry, name_entry, price_entry, qty_entry, expiry_entry):
            e.delete(0, tk.END)
        view_medicines()
    except Exception as ex:
        _flash(f"Error: {ex}", C["red"])

def delete_medicine():
    if SESSION["role"] != "admin":
        _flash("⛔  Admin only: Delete Medicine.", C["red"]); return
    sel = tree.selection()
    if not sel:
        _flash("Select a row to delete.", C["amber"]); return
    med = tree.item(sel[0])["values"]
    if messagebox.askyesno("Confirm", f"Delete '{med[1]}'?"):
        cursor.execute("DELETE FROM medicines WHERE med_id=?", (med[0],))
        conn.commit()
        _flash(f"Deleted: {med[1]}", C["red"])
        view_medicines()

def search_medicine():
    q = name_entry.get().strip()
    for r in tree.get_children():
        tree.delete(r)
    cursor.execute(
        "SELECT * FROM medicines WHERE name LIKE ? OR med_id LIKE ?",
        (f"%{q}%", f"%{q}%"))
    for i, row in enumerate(cursor.fetchall()):
        tree.insert("", tk.END, values=row,
                    tags=("even" if i % 2 == 0 else "odd",))

def update_stock():
    if SESSION["role"] != "admin":
        _flash("⛔  Admin only: Restock.", C["red"]); return
    sel = tree.selection()
    if not sel:
        _flash("Select a row to restock.", C["amber"]); return
    med   = tree.item(sel[0])["values"]
    delta = simpledialog.askinteger("Restock",
                f"Add units to '{med[1]}':", minvalue=1)
    if delta:
        cursor.execute("UPDATE medicines SET quantity=? WHERE med_id=?",
                       (med[3] + delta, med[0]))
        conn.commit()
        _flash(f"Restocked: {med[1]}  +{delta} units", C["green"])
        view_medicines()

def select_medicine(event):
    sel = tree.selection()
    if not sel:
        return
    data = tree.item(sel[0])["values"]
    bill_med_entry.config(state="normal")
    bill_med_entry.delete(0, tk.END)
    bill_med_entry.insert(0, str(data[1]))
    bill_med_entry.config(state="readonly")
    _price_raw.set(str(data[2]))
    _stock_raw.set(str(data[3]))
    v_price.set(f"₹  {float(data[2]):.2f}")
    v_stock.set(f"{int(data[3])} units")
    v_total.set("₹  0.00")
    bill_qty_entry.delete(0, tk.END)
    bill_qty_entry.focus()
    _flash(f"Selected: {data[1]}   |   Stock: {data[3]}   |   Price: ₹{float(data[2]):.2f}", C["teal"])

def calculate_total(event=None):
    try:
        qty = int(bill_qty_entry.get())
        price = float(_price_raw.get())
        v_total.set(f"₹  {qty * price:.2f}")
    except Exception:
        v_total.set("₹  0.00")

def view_saved_bills():
    cursor.execute("SELECT customer, total, date FROM bills ORDER BY id DESC")
    records = cursor.fetchall()

    if not records:
        messagebox.showinfo("Bills", "No saved bills found")
        return

    data = "\n🧾 SAVED BILLS\n"
    data += "-"*40 + "\n"

    for r in records:
        data += f"{r[0]} | ₹{r[1]} | {r[2]}\n"

    bill_text.config(state="normal")
    bill_text.delete("1.0", tk.END)
    bill_text.insert(tk.END, data)
    bill_text.config(state="disabled")

# ------------------- ADD TO CART -------------------
def add_to_cart():
    try:
        name = bill_med_entry.get()
        qty = int(bill_qty_entry.get())
        price = float(_price_raw.get())

        if not name:
            _flash("Select a medicine first", C["amber"])
            return

        total = qty * price
        cart.append((name, qty, price, total))

        _flash(f"Added to cart: {name} x{qty}", C["green"])

        bill_qty_entry.delete(0, tk.END)
        v_total.set("₹  0.00")

    except:
        _flash("Invalid input", C["red"])


# ------------------- GENERATE BILL -------------------
def generate_bill():
    try:
        customer = customer_entry.get().strip()

        if not customer:
            _flash("Enter customer name!", C["red"])
            return

        if not cart:
            _flash("Cart is empty!", C["amber"])
            return

        now = datetime.now()
        grand_total = 0
        receipt = """
------------------------------
   MEDSTORE PRO - RECEIPT
------------------------------
"""

        receipt += f"Date : {now.strftime('%d %b %Y')}\n"
        receipt += f"Time : {now.strftime('%H:%M:%S')}\n"
        receipt += f"Customer : {customer}\n"
        receipt += "-" * 30 + "\n"

        # 🔥 LOOP THROUGH CART
        for item in cart:
            name, qty, price, total = item

            # Update stock
            cursor.execute(
                "UPDATE medicines SET quantity = quantity - ? WHERE name=?",
                (qty, name)
            )

            # Save each item in DB
            cursor.execute("""
            INSERT INTO sales (customer, medicine, quantity, total, time)
            VALUES (?, ?, ?, ?, ?)
            """, (
                customer, name, qty, total,
                now.strftime("%Y-%m-%d %H:%M:%S")
            ))

            receipt += f"{name} x{qty}  = ₹{total:.2f}\n"
            grand_total += total

        receipt += "-" * 30 + "\n"
        receipt += f"TOTAL : ₹{grand_total:.2f}\n"
        receipt += "-" * 30 + "\n"

        conn.commit()

        # Show receipt
        bill_text.config(state="normal")
        bill_text.delete("1.0", tk.END)
        bill_text.insert(tk.END, receipt)
        bill_text.config(state="disabled")

        # 🔥 CLEAR CART AFTER BILL
        cart.clear()

        _flash("Bill generated from cart ✅", C["green"])

    except Exception as ex:
        print("ERROR:", ex)
        _flash(f"Error: {ex}", C["red"])

# ------------------- SAVE BILL -------------------
def save_bill():
    try:
        data = bill_text.get("1.0", tk.END).strip()

        if not data:
            _flash("Generate a bill first.", C["amber"])
            return

        filename = f"bill_{datetime.now().strftime('%Y%m%d_%H%M%S')}.txt"

        with open(filename, "w", encoding="utf-8") as f:
            f.write(data)

        _flash(f"Saved → {filename}", C["teal"])

    except Exception as ex:
        print("ERROR:", ex)
        _flash(f"Error saving bill: {ex}", C["red"])


# ------------------- VIEW CUSTOMER HISTORY -------------------
def view_customer_history():
    try:
        customer = customer_entry.get().strip()

        if not customer:
            _flash("Enter customer name first.", C["amber"])
            return

        cursor.execute("""
            SELECT medicine, quantity, total, time
            FROM sales
            WHERE customer=?
            ORDER BY time DESC
        """, (customer,))

        records = cursor.fetchall()

        if not records:
            messagebox.showinfo("History", "No records found.")
            return

        history = f"\n🧾 PURCHASE HISTORY — {customer}\n"
        history += "-" * 45 + "\n"

        for r in records:
            history += f"{r[0]} | Qty:{r[1]} | ₹{r[2]} | {r[3]}\n"

        history += "-" * 45 + "\n"

        bill_text.config(state="normal")
        bill_text.delete("1.0", tk.END)
        bill_text.insert(tk.END, history)
        bill_text.config(state="disabled")

    except Exception as ex:
        print("ERROR:", ex)
        _flash(f"Error: {ex}", C["red"])

    _flash(f"Loaded history for {customer}", C["blue"])
# ══════════════════════════════════════════════════════════════
#  LOGIN / REGISTER LOGIC
# ══════════════════════════════════════════════════════════════
def _do_login(u_entry, p_entry, err_lbl):
    username = u_entry.get().strip()
    password = p_entry.get().strip()
    if not username or not password:
        err_lbl.config(text="⚠  Please fill in both fields.")
        return
    cursor.execute("SELECT role FROM users WHERE username=? AND password=?",
                   (username, _hash(password)))
    row = cursor.fetchone()
    if row:
        SESSION["username"] = username
        SESSION["role"]     = row[0]
        v_logged_user.set(f"⚕  {username}  [{row[0].upper()}]")
        _show_main()
    else:
        err_lbl.config(text="⚠  Invalid username or password.")
        p_entry.delete(0, tk.END)

def _do_register(u_entry, p_entry, cp_entry, role_var, err_lbl, win):
    username  = u_entry.get().strip()
    password  = p_entry.get().strip()
    cpassword = cp_entry.get().strip()
    role      = role_var.get()

    if not username or not password:
        err_lbl.config(text="⚠  Username and password required."); return
    if len(password) < 6:
        err_lbl.config(text="⚠  Password must be at least 6 characters."); return
    if password != cpassword:
        err_lbl.config(text="⚠  Passwords do not match."); return

    # Only admin can create admin accounts
    if role == "admin" and SESSION["role"] != "admin":
        err_lbl.config(text="⚠  Only an admin can create admin accounts."); return

    cursor.execute("SELECT 1 FROM users WHERE username=?", (username,))
    if cursor.fetchone():
        err_lbl.config(text="⚠  Username already taken."); return

    cursor.execute("INSERT INTO users VALUES (?,?,?,?)",
                   (username, _hash(password), role,
                    datetime.now().strftime("%Y-%m-%d %H:%M:%S")))
    conn.commit()
    win.destroy()
    _flash(f"Account created: {username}  [{role}]", C["green"])

def _do_logout():
    SESSION["username"] = None
    SESSION["role"]     = None
    v_logged_user.set("")
    _show_login()

def _show_register_window():
    """Popup register form — accessible from login screen."""
    win = tk.Toplevel(root)
    win.title("Register — MedStore Pro")
    win.configure(bg=C["bg_card"])
    win.geometry("420x520")
    win.resizable(False, False)
    win.grab_set()

    tk.Label(win, text="⚕  CREATE ACCOUNT", font=FNT["login_h"],
             fg=C["teal"], bg=C["bg_card"]).pack(pady=(30, 4))
    tk.Label(win, text="Fill in the details below", font=FNT["tiny"],
             fg=C["text_mid"], bg=C["bg_card"]).pack(pady=(0, 20))

    card = tk.Frame(win, bg=C["bg_card"])
    card.pack(padx=40, fill="x")

    _flbl(card, "USERNAME").pack(anchor="w", pady=(8,2))
    u_e = _dark_entry(card, width=30); u_e.pack(ipady=8, fill="x")

    _flbl(card, "PASSWORD").pack(anchor="w", pady=(12,2))
    p_e = _dark_entry(card, width=30, show="●"); p_e.pack(ipady=8, fill="x")

    _flbl(card, "CONFIRM PASSWORD").pack(anchor="w", pady=(12,2))
    cp_e = _dark_entry(card, width=30, show="●"); cp_e.pack(ipady=8, fill="x")

    _flbl(card, "ROLE").pack(anchor="w", pady=(12,2))
    role_var = tk.StringVar(value="pharmacist")
    role_frame = tk.Frame(card, bg=C["bg_card"])
    role_frame.pack(anchor="w")
    for val, label in [("pharmacist","Pharmacist"), ("admin","Admin")]:
        tk.Radiobutton(role_frame, text=label, variable=role_var, value=val,
                       font=FNT["body"], fg=C["text_hi"], bg=C["bg_card"],
                       selectcolor=C["bg_input"],
                       activebackground=C["bg_card"],
                       activeforeground=C["teal"]).pack(side="left", padx=(0,16))

    err_lbl = tk.Label(card, text="", font=FNT["tiny"],
                       fg=C["red"], bg=C["bg_card"])
    err_lbl.pack(pady=(10,0))

    _rounded_btn(card, "  CREATE ACCOUNT  ", C["teal"],
                 lambda: _do_register(u_e, p_e, cp_e, role_var, err_lbl, win),
                 width=28, pady=10).pack(pady=(14,0), fill="x")

    u_e.focus()
    win.bind("<Return>", lambda e: _do_register(u_e, p_e, cp_e, role_var, err_lbl, win))

# ══════════════════════════════════════════════════════════════
#  SCREEN SWITCHING
# ══════════════════════════════════════════════════════════════
def _show_login():
    if main_frame:
        main_frame.pack_forget()
    login_frame.pack(fill="both", expand=True)
    _rebuild_login()

def _show_main():
    login_frame.pack_forget()
    main_frame.pack(fill="both", expand=True)
    # Apply role restrictions
    _apply_role_ui()
    view_medicines()

def _apply_role_ui():
    """Grey-out / re-enable admin-only buttons based on current role."""
    is_admin = SESSION["role"] == "admin"
    for btn, admin_only in _inv_buttons:
        if admin_only:
            btn.config(
                state="normal" if is_admin else "disabled",
                cursor="hand2" if is_admin else "arrow",
            )
    # Show role badge colour in topbar
    badge_col = C["teal"] if is_admin else C["blue"]
    topbar_user_lbl.config(fg=badge_col)

# ══════════════════════════════════════════════════════════════
#  BUILD LOGIN SCREEN
# ══════════════════════════════════════════════════════════════
login_frame = tk.Frame(root, bg=C["bg_root"])

_login_inner_ref = [None]  # mutable ref to rebuild inner widgets

def _rebuild_login():
    for w in login_frame.winfo_children():
        w.destroy()

    # Centre card
    outer = tk.Frame(login_frame, bg=C["bg_root"])
    outer.place(relx=0.5, rely=0.5, anchor="center")

    card = tk.Frame(outer, bg=C["bg_card"],
                    highlightthickness=1, highlightbackground=C["border_hi"])
    card.pack(ipadx=50, ipady=40)

    # Logo
    tk.Label(card, text="⚕", font=("Georgia", 48, "bold"),
             fg=C["teal"], bg=C["bg_card"]).pack(pady=(30, 0))
    tk.Label(card, text="MEDSTORE PRO", font=FNT["brand_xl"],
             fg=C["teal"], bg=C["bg_card"]).pack()
    tk.Label(card, text="Sign in to continue", font=FNT["tiny"],
             fg=C["text_mid"], bg=C["bg_card"]).pack(pady=(4, 28))

    _sep(card).pack(fill="x", padx=30, pady=(0,20))

    inner = tk.Frame(card, bg=C["bg_card"])
    inner.pack(padx=40)

    _flbl(inner, "USERNAME").pack(anchor="w", pady=(0,3))
    u_e = _dark_entry(inner, width=30)
    u_e.pack(ipady=9, fill="x", pady=(0,14))

    _flbl(inner, "PASSWORD").pack(anchor="w", pady=(0,3))

    pw_frame = tk.Frame(inner, bg=C["bg_card"])
    pw_frame.pack(fill="x", pady=(0,6))
    p_e = _dark_entry(pw_frame, width=26, show="●")
    p_e.pack(side="left", ipady=9, fill="x", expand=True)

    # Show/hide password toggle
    show_var = tk.BooleanVar(value=False)
    def _toggle_pw():
        p_e.config(show="" if show_var.get() else "●")
    tk.Checkbutton(pw_frame, text="👁", variable=show_var,
                   command=_toggle_pw,
                   bg=C["bg_card"], fg=C["text_mid"],
                   selectcolor=C["bg_card"],
                   activebackground=C["bg_card"],
                   relief="flat", bd=0,
                   font=FNT["body"]).pack(side="left", padx=(6,0))

    err_lbl = tk.Label(inner, text="", font=FNT["tiny"],
                       fg=C["red"], bg=C["bg_card"], width=32)
    err_lbl.pack(pady=(4, 0))

    _rounded_btn(inner, "  SIGN IN  ", C["teal"],
                 lambda: _do_login(u_e, p_e, err_lbl),
                 width=30, pady=11).pack(pady=(16, 8), fill="x")

    _sep(inner).pack(fill="x", pady=10)

    tk.Button(inner, text="Don't have an account?  Register →",
              font=FNT["tiny"], fg=C["blue"], bg=C["bg_card"],
              relief="flat", bd=0, cursor="hand2",
              activeforeground=C["teal"], activebackground=C["bg_card"],
              command=_show_register_window).pack()

    tk.Label(card, text="Default admin: admin / admin123",
             font=FNT["tiny"], fg=C["text_dim"], bg=C["bg_card"]).pack(pady=(20,10))

    u_e.focus()
    u_e.bind("<Return>", lambda e: p_e.focus())
    p_e.bind("<Return>", lambda e: _do_login(u_e, p_e, err_lbl))

# ══════════════════════════════════════════════════════════════
#  BUILD MAIN APP FRAME
# ══════════════════════════════════════════════════════════════
main_frame = tk.Frame(root, bg=C["bg_root"])

# ── TOP BAR ───────────────────────────────────────────────────
topbar = tk.Frame(main_frame, bg=C["bg_card"],
                  highlightthickness=1, highlightbackground=C["border"])
topbar.pack(fill="x", side="top")

tk.Label(topbar, text="⚕  MEDSTORE PRO", font=FNT["brand"],
         fg=C["teal"], bg=C["bg_card"]).pack(side="left", padx=20, pady=13)

# Logout button
_rounded_btn(topbar, "⏻  Logout", C["red_dim"], _do_logout,
             width=12, pady=7).pack(side="right", padx=14, pady=10)

# Logged-in user badge
topbar_user_lbl = tk.Label(topbar, textvariable=v_logged_user,
                            font=FNT["label"], fg=C["teal"], bg=C["bg_card"])
topbar_user_lbl.pack(side="right", padx=(0, 6))

for lbl_txt, var, col in [("PRODUCTS", v_items, C["blue"]),
                           ("TOTAL UNITS", v_units, C["teal"])]:
    f = tk.Frame(topbar, bg=C["bg_card"])
    f.pack(side="right", padx=20, pady=8)
    tk.Label(f, textvariable=var, font=FNT["badge"],
             fg=col, bg=C["bg_card"]).pack()
    tk.Label(f, text=lbl_txt, font=FNT["tiny"],
             fg=C["text_dim"], bg=C["bg_card"]).pack()

flash_lbl = tk.Label(topbar, text="", font=FNT["body"],
                     fg=C["teal"], bg=C["bg_card"])
flash_lbl.pack(side="left", padx=16)

# ── SCROLLABLE BODY ───────────────────────────────────────────
scroll_wrap = ScrollableFrame(main_frame, bg=C["bg_root"])
scroll_wrap.pack(fill="both", expand=True)
page = scroll_wrap.inner

# ══════════════════════════════════════════════════════════════
#  SECTION 1 — INVENTORY
# ══════════════════════════════════════════════════════════════
inv_row = tk.Frame(page, bg=C["bg_root"])
inv_row.pack(fill="both", expand=True, padx=14, pady=(14, 8))

# Sidebar
sidebar = tk.Frame(inv_row, bg=C["bg_sidebar"],
                   highlightthickness=1, highlightbackground=C["border"])
sidebar.pack(side="left", fill="y", padx=(0, 10))
sidebar.pack_propagate(False)
sidebar.config(width=230)

_section_head(sidebar, "◈", "Inventory Panel").pack(fill="x", padx=14, pady=(16, 8))

inv_entries = []
for lbl_txt in ("MED ID", "NAME", "PRICE  ₹", "QUANTITY", "EXPIRY"):
    _flbl(sidebar, lbl_txt).pack(anchor="w", padx=14, pady=(6, 1))
    e = _dark_entry(sidebar, width=21)
    e.pack(padx=14, pady=(0, 2), ipady=7, fill="x")
    inv_entries.append(e)
med_id_entry, name_entry, price_entry, qty_entry, expiry_entry = inv_entries

_sep(sidebar).pack(fill="x", padx=14, pady=12)

for txt, col, cmd, admin_only in [
    ("＋  Add",       C["teal"],   add_medicine,    True),
    ("⌕  Search",    C["blue"],   search_medicine,  False),
    ("↻  View All",  C["violet"], view_medicines,   False),
    ("▲  Restock",   C["green"],  update_stock,     True),
    ("✕  Delete",    C["red"],    delete_medicine,  True),
]:
    btn = _rounded_btn(sidebar, txt, col, cmd)
    btn.pack(padx=14, pady=4, fill="x")
    _inv_buttons.append((btn, admin_only))

# Role legend
_sep(sidebar).pack(fill="x", padx=14, pady=(12, 4))
tk.Label(sidebar, text="🔒 = Admin only", font=FNT["tiny"],
         fg=C["text_dim"], bg=C["bg_sidebar"]).pack(padx=14, anchor="w", pady=(0,12))

# Inventory Table
table_card = tk.Frame(inv_row, bg=C["bg_card"],
                      highlightthickness=1, highlightbackground=C["border"])
table_card.pack(side="left", fill="both", expand=True)

_section_head(table_card, "◉",
              "Medicine Inventory  —  click a row to auto-fill billing").pack(
    fill="x", padx=14, pady=(14, 4))

cols = ("ID", "Name", "Price ₹", "Qty", "Expiry")
tree = ttk.Treeview(table_card, columns=cols,
                    show="headings", style="MS.Treeview",
                    selectmode="browse")
for c, w in zip(cols, [90, 230, 90, 65, 105]):
    tree.heading(c, text=c)
    tree.column(c, anchor="center", width=w, minwidth=w)
tree.tag_configure("even", background=C["bg_table"])
tree.tag_configure("odd",  background=C["bg_row_alt"])

def _tree_bind_scroll(e):
    tree.bind_all("<MouseWheel>", lambda ev: tree.yview_scroll(int(-1*(ev.delta/120)), "units"))
    tree.bind_all("<Button-4>",   lambda ev: tree.yview_scroll(-3, "units"))
    tree.bind_all("<Button-5>",   lambda ev: tree.yview_scroll(3, "units"))

def _tree_unbind_scroll(e):
    tree.unbind_all("<MouseWheel>")
    tree.unbind_all("<Button-4>")
    tree.unbind_all("<Button-5>")

tree.bind("<Enter>", _tree_bind_scroll)
tree.bind("<Leave>", _tree_unbind_scroll)

vsb = ttk.Scrollbar(table_card, orient="vertical", command=tree.yview)
tree.configure(yscrollcommand=vsb.set)
tree.pack(side="left", fill="both", expand=True, padx=(14, 0), pady=(0, 14))
vsb.pack(side="right", fill="y", pady=(0, 14), padx=(0, 6))
tree.bind("<<TreeviewSelect>>", select_medicine)

# ══════════════════════════════════════════════════════════════
#  SECTION 2 — BILLING COUNTER
# ══════════════════════════════════════════════════════════════
bill_card = tk.Frame(page, bg=C["bg_card"],
                     highlightthickness=1, highlightbackground=C["border"])
bill_card.pack(fill="x", padx=14, pady=(0, 14))

_section_head(bill_card, "◆", "Billing Counter").pack(
    fill="x", padx=14, pady=(16, 10))

inp_row = tk.Frame(bill_card, bg=C["bg_card"])
inp_row.pack(fill="x", padx=14, pady=(0, 10))

col_cust, customer_entry = _inp_block(inp_row, "CUSTOMER NAME", width=22)
col_cust.pack(side="left", padx=(0, 20))

col_med, bill_med_entry = _inp_block(
    inp_row, "SELECTED MEDICINE  (click table row above)", width=28, state="readonly")
col_med.pack(side="left", padx=(0, 20))

col_qty, bill_qty_entry = _inp_block(inp_row, "QUANTITY", width=10)
col_qty.pack(side="left")
bill_qty_entry.bind("<KeyRelease>", calculate_total)

kpi_row = tk.Frame(bill_card, bg=C["bg_card"])
kpi_row.pack(fill="x", padx=14, pady=(0, 10))

for kpi_lbl, var, col in [
    ("UNIT PRICE", v_price, C["teal"]),
    ("IN STOCK",   v_stock, C["blue"]),
    ("TOTAL DUE",  v_total, C["amber"]),
]:
    kf = tk.Frame(kpi_row, bg=C["bg_card"],
                  highlightthickness=1, highlightbackground=C["border"])
    kf.pack(side="left", padx=(0, 14), pady=4, ipadx=20, ipady=10)
    tk.Label(kf, text=kpi_lbl, font=FNT["label"],
             fg=C["text_dim"], bg=C["bg_card"]).pack()
    tk.Label(kf, textvariable=var, font=FNT["badge"],
             fg=col, bg=C["bg_card"]).pack()

tk.Label(kpi_row,
         text="← Click any inventory row to auto-fill medicine & price",
         font=FNT["tiny"], fg=C["text_dim"], bg=C["bg_card"]).pack(
    side="left", padx=12)

act_row = tk.Frame(bill_card, bg=C["bg_card"])
act_row.pack(fill="x", padx=14, pady=(0, 14))

_rounded_btn(act_row, "⚡  Generate Bill", C["green"],
             generate_bill, width=20, padx=12, pady=11).pack(side="left", padx=(0, 10))

_rounded_btn(act_row, "💾  Save Receipt",  C["blue"],
             save_bill, width=20, padx=12, pady=11).pack(side="left")

_rounded_btn(act_row, "📜  View History", C["violet"],
             view_customer_history, width=20).pack(side="left", padx=10)

_rounded_btn(act_row, "🛒  Add to Cart", C["amber"],
             add_to_cart, width=20).pack(side="left", padx=10)

_rounded_btn(act_row, "📂  Saved Bills", C["blue"],
             view_saved_bills, width=20).pack(side="left", padx=10)


bill_text = tk.Text(
    bill_card, height=13,
    font=FNT["receipt"],
    bg=C["receipt_bg"], fg=C["receipt_fg"],
    insertbackground=C["teal"],
    selectbackground=C["teal_dim"],
    relief="flat", bd=0, padx=14, pady=10,
    state="disabled",
    highlightthickness=1,
    highlightbackground=C["border"],
)
bill_text.pack(fill="x", padx=14, pady=(0, 16))

# ══════════════════════════════════════════════════════════════
#  LAUNCH — show login first
# ══════════════════════════════════════════════════════════════
_show_login()
root.mainloop()

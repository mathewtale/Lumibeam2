window.themeManager = {
    setTheme: function (theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem('theme', theme);
    },

    getTheme: function () {
        return localStorage.getItem('theme') || 'light';
    },

    toggleTheme: function () {
        let currentTheme = this.getTheme();
        let newTheme = currentTheme === 'light' ? 'dark' : 'light';

        this.setTheme(newTheme);

        return newTheme;
    }
};
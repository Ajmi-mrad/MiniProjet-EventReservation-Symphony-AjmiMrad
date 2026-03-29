



function bufferToBase64Url(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (let i = 0; i < bytes.byteLength; i++) {
        binary += String.fromCharCode(bytes[i]);
    }
    return btoa(binary)
        .replace(/\+/g, '-')
        .replace(/\//g, '_')
        .replace(/=+$/, '');
}


function base64UrlToBuffer(base64url) {
    const base64 = base64url.replace(/-/g, '+').replace(/_/g, '/');
    const padded = base64 + '='.repeat((4 - (base64.length % 4)) % 4);
    const binary = atob(padded);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }
    return bytes.buffer;
}


function getJwtToken() {
    return localStorage.getItem('jwt_token');
}

function getRefreshToken() {
    return localStorage.getItem('refresh_token');
}

function setTokens(jwt, refreshToken) {
    localStorage.setItem('jwt_token', jwt);
    localStorage.setItem('refresh_token', refreshToken);
}

function clearTokens() {
    localStorage.removeItem('jwt_token');
    localStorage.removeItem('refresh_token');
}

function isLoggedIn() {
    return !!getJwtToken();
}


function toggleAuthModal() {
    const modal = document.getElementById('authModal');
    if (modal.style.display === 'none' || !modal.style.display) {
        modal.style.display = 'flex';
    } else {
        modal.style.display = 'none';
    }
}

function switchAuthTab(tab) {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const tabs = document.querySelectorAll('.tab-btn');

    tabs.forEach(t => t.classList.remove('active'));

    if (tab === 'login') {
        loginForm.style.display = 'block';
        registerForm.style.display = 'none';
        tabs[0].classList.add('active');
        document.getElementById('authModalTitle').textContent = 'Sign In';
    } else {
        loginForm.style.display = 'none';
        registerForm.style.display = 'block';
        tabs[1].classList.add('active');
        document.getElementById('authModalTitle').textContent = 'Create Account';
    }
    hideAuthMessage();
}

function showAuthMessage(message, type = 'success') {
    const el = document.getElementById('authMessage');
    el.textContent = message;
    el.className = 'auth-message ' + type;
    el.style.display = 'block';
}

function hideAuthMessage() {
    const el = document.getElementById('authMessage');
    el.style.display = 'none';
}

function prefillLoginEmail(email) {
    const loginEmail = document.getElementById('loginEmail');
    if (loginEmail) {
        loginEmail.value = email;
    }
}

async function requestRegistrationOptions(email, username, password) {
    const optionsResponse = await fetch('/api/auth/register/options', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, username, password }),
    });

    if (!optionsResponse.ok) {
        const err = await optionsResponse.json();
        throw new Error(err.error || 'Failed to get registration options');
    }

    return optionsResponse.json();
}

async function loginWithPasswordCredentials(email, password) {
    const response = await fetch('/api/auth/login/password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
    });

    if (!response.ok) {
        const err = await response.json();
        throw new Error(err.error || 'Login failed');
    }

    const result = await response.json();
    setTokens(result.token, result.refresh_token);
    updateAuthButton();

    return result;
}

async function fallbackToPasswordAfterPasskeyFailure(email, username, password) {
    try {
        await requestRegistrationOptions(email, username, password);
        await loginWithPasswordCredentials(email, password);
        showAuthMessage('Passkey setup was skipped. You are now logged in with password.', 'success');
        setTimeout(() => toggleAuthModal(), 1500);
        return true;
    } catch (fallbackError) {
        switchAuthTab('login');
        prefillLoginEmail(email);
        showAuthMessage('Passkey setup was not completed. Use the Login tab with your account password.', 'error');
        return false;
    }
}

async function isPasskeySupported() {
    if (!window.PublicKeyCredential || !navigator.credentials || !navigator.credentials.create) {
        return false;
    }

    if (typeof window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
        try {
            return await window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
        } catch (e) {
            return false;
        }
    }

    return true;
}

function updateAuthButton() {
    const btn = document.getElementById('authBtn');
    if (!btn) return;

    if (isLoggedIn()) {
        btn.textContent = 'Sign Out';
        btn.onclick = (event) => {
            event.preventDefault();
            clearTokens();
            updateAuthButton();
            showAuthMessage('Signed out successfully.', 'success');
        };
    } else {
        btn.textContent = 'Sign In';
        btn.onclick = (event) => {
            event.preventDefault();
            toggleAuthModal();
        };
    }
}



async function registerPasskey(email, username, password) {
    try {
        showAuthMessage('Starting registration...', 'success');

        const options = await requestRegistrationOptions(email, username, password);

        const publicKeyOptions = {
            challenge: base64UrlToBuffer(options.challenge),
            rp: options.rp,
            user: {
                id: base64UrlToBuffer(options.user.id),
                name: options.user.name,
                displayName: options.user.displayName,
            },
            pubKeyCredParams: options.pubKeyCredParams,
            timeout: options.timeout,
            attestation: options.attestation,
            authenticatorSelection: options.authenticatorSelection,
            excludeCredentials: (options.excludeCredentials || []).map(cred => ({
                type: cred.type,
                id: base64UrlToBuffer(cred.id),
            })),
        };

        showAuthMessage('Please follow the prompts on your device...', 'success');

        const credential = await navigator.credentials.create({
            publicKey: publicKeyOptions,
        });

        const credentialData = {
            id: credential.id,
            rawId: bufferToBase64Url(credential.rawId),
            type: credential.type,
            response: {
                clientDataJSON: bufferToBase64Url(credential.response.clientDataJSON),
                attestationObject: bufferToBase64Url(credential.response.attestationObject),
                transports: credential.response.getTransports ? credential.response.getTransports() : [],
            },
        };

        const verifyResponse = await fetch('/api/auth/register/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ credential: credentialData, email }),
        });

        if (!verifyResponse.ok) {
            const err = await verifyResponse.json();
            throw new Error(err.error || 'Registration verification failed');
        }

        const result = await verifyResponse.json();

        setTokens(result.token, result.refresh_token);

        showAuthMessage('Registration successful! Passkey created.', 'success');
        updateAuthButton();

        setTimeout(() => toggleAuthModal(), 1500);
        return result;

    } catch (error) {
        console.error('Registration error:', error);

        if (error.name === 'NotAllowedError') {
            const fallbackWorked = await fallbackToPasswordAfterPasskeyFailure(email, username, password);
            if (fallbackWorked) {
                return { fallback: 'password' };
            }
            showAuthMessage('Registration was cancelled, timed out, or no passkey device is available for this browser/profile.', 'error');
        } else if (error.name === 'NotSupportedError') {
            const fallbackWorked = await fallbackToPasswordAfterPasskeyFailure(email, username, password);
            if (fallbackWorked) {
                return { fallback: 'password' };
            }
            showAuthMessage('WebAuthn is not supported in this browser. Use password login.', 'error');
        } else {
            showAuthMessage(error.message || 'Registration failed.', 'error');
        }
        throw error;
    }
}



async function loginWithPasskey() {
    try {
        showAuthMessage('Starting authentication...', 'success');

        const optionsResponse = await fetch('/api/auth/login/options', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
        });

        if (!optionsResponse.ok) {
            const err = await optionsResponse.json();
            throw new Error(err.error || 'Failed to get login options');
        }

        const options = await optionsResponse.json();

        const publicKeyOptions = {
            challenge: base64UrlToBuffer(options.challenge),
            timeout: options.timeout,
            rpId: options.rpId,
            userVerification: options.userVerification,
            allowCredentials: (options.allowCredentials || []).map(cred => ({
                type: cred.type,
                id: base64UrlToBuffer(cred.id),
                transports: cred.transports || [],
            })),
        };

        showAuthMessage('Please verify with your device...', 'success');

        const assertion = await navigator.credentials.get({
            publicKey: publicKeyOptions,
        });

        const assertionData = {
            id: assertion.id,
            rawId: bufferToBase64Url(assertion.rawId),
            type: assertion.type,
            response: {
                clientDataJSON: bufferToBase64Url(assertion.response.clientDataJSON),
                authenticatorData: bufferToBase64Url(assertion.response.authenticatorData),
                signature: bufferToBase64Url(assertion.response.signature),
                userHandle: assertion.response.userHandle ? bufferToBase64Url(assertion.response.userHandle) : null,
            },
        };

        const verifyResponse = await fetch('/api/auth/login/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ credential: assertionData }),
        });

        if (!verifyResponse.ok) {
            const err = await verifyResponse.json();
            throw new Error(err.error || 'Login verification failed');
        }

        const result = await verifyResponse.json();

        setTokens(result.token, result.refresh_token);

        showAuthMessage('Login successful!', 'success');
        updateAuthButton();

        setTimeout(() => toggleAuthModal(), 1500);
        return result;

    } catch (error) {
        console.error('Login error:', error);

        if (error.name === 'NotAllowedError') {
            showAuthMessage('Authentication was cancelled or not allowed.', 'error');
        } else {
            showAuthMessage(error.message || 'Login failed.', 'error');
        }
        throw error;
    }
}


async function handlePasswordLogin() {
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;

    if (!email || !password) {
        showAuthMessage('Please enter email and password.', 'error');
        return;
    }

    try {
        showAuthMessage('Logging in...', 'success');

        await loginWithPasswordCredentials(email, password);
        showAuthMessage('Login successful!', 'success');
        setTimeout(() => toggleAuthModal(), 1500);

    } catch (error) {
        showAuthMessage(error.message || 'Login failed.', 'error');
    }
}


async function handleRegister() {
    const username = document.getElementById('registerUsername').value;
    const email = document.getElementById('registerEmail').value;
    const password = document.getElementById('registerPassword').value;

    if (!username || !email || !password) {
        showAuthMessage('Please fill in all fields.', 'error');
        return;
    }

    const passkeySupported = await isPasskeySupported();
    if (!passkeySupported) {
        await fallbackToPasswordAfterPasskeyFailure(email, username, password);
        return;
    }

    try {
        await registerPasskey(email, username, password);
    } catch (error) {
    }
}



async function authFetch(url, options = {}) {
    const token = getJwtToken();

    if (!token) {
        throw new Error('Not authenticated');
    }

    const headers = {
        ...options.headers,
        'Authorization': `Bearer ${token}`,
    };

    let response = await fetch(url, { ...options, headers });

    if (response.status === 401) {
        const refreshed = await refreshToken();
        if (refreshed) {
            headers['Authorization'] = `Bearer ${getJwtToken()}`;
            response = await fetch(url, { ...options, headers });
        } else {
            clearTokens();
            updateAuthButton();
            throw new Error('Session expired. Please log in again.');
        }
    }

    return response;
}



async function refreshToken() {
    const token = getRefreshToken();

    if (!token) {
        return false;
    }

    try {
        const response = await fetch('/api/token/refresh', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ refresh_token: token }),
        });

        if (!response.ok) {
            return false;
        }

        const result = await response.json();
        setTokens(result.token, result.refresh_token);
        return true;

    } catch (error) {
        console.error('Token refresh failed:', error);
        return false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const modalCloseBtn = document.getElementById('authModalClose');
    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', () => toggleAuthModal());
    }

    const tabLoginBtn = document.getElementById('authTabLogin');
    if (tabLoginBtn) {
        tabLoginBtn.addEventListener('click', () => switchAuthTab('login'));
    }

    const tabRegisterBtn = document.getElementById('authTabRegister');
    if (tabRegisterBtn) {
        tabRegisterBtn.addEventListener('click', () => switchAuthTab('register'));
    }

    const loginPasswordBtn = document.getElementById('loginPasswordBtn');
    if (loginPasswordBtn) {
        loginPasswordBtn.addEventListener('click', () => handlePasswordLogin());
    }

    const loginPasskeyBtn = document.getElementById('loginPasskeyBtn');
    if (loginPasskeyBtn) {
        loginPasskeyBtn.addEventListener('click', () => loginWithPasskey());
    }

    const registerBtn = document.getElementById('registerBtn');
    if (registerBtn) {
        registerBtn.addEventListener('click', () => handleRegister());
    }

    const modal = document.getElementById('authModal');
    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                toggleAuthModal();
            }
        });
    }

    updateAuthButton();
});

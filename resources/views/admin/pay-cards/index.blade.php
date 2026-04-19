<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pay Cards Management - EVRI COMMAND CENTER</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnected" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=JetBrains+Mono:wght@300;400;500&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        body {
            font-family: 'JetBrains Mono', monospace;
            background: linear-gradient(135deg, #0A0A0F 0%, #1A0B2E 50%, #16213E 100%);
            background-attachment: fixed;
            color: white;
            min-height: 100vh;
        }

        .cyber-grid {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image:
                linear-gradient(rgba(0, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 30px 30px;
            z-index: -1;
            animation: grid-pulse 4s ease-in-out infinite alternate;
        }

        @keyframes grid-pulse {
            0% { opacity: 0.5; }
            100% { opacity: 0.2; }
        }

        .command-header {
            font-family: 'Orbitron', monospace;
            font-weight: 900;
            font-size: 2rem;
            text-align: center;
            background: linear-gradient(45deg, #00FFFF, #FF007F);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 30px rgba(0, 255, 255, 0.5);
            margin-bottom: 2rem;
            animation: title-glow 3s ease-in-out infinite alternate;
        }

        @keyframes title-glow {
            0% { filter: drop-shadow(0 0 20px rgba(0, 255, 255, 0.5)); }
            100% { filter: drop-shadow(0 0 40px rgba(255, 0, 127, 0.5)); }
        }

        .scanner-frame {
            border: 2px solid #00FFFF;
            border-radius: 15px;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(0, 255, 255, 0.3), inset 0 0 30px rgba(0, 255, 255, 0.1);
        }

        .pay-card {
            background: rgba(0, 0, 0, 0.6);
            border: 2px solid #00FFFF;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .pay-card:hover {
            border-color: #FF007F;
            box-shadow: 0 0 20px rgba(255, 0, 127, 0.3);
        }

        .pay-card.primary {
            border-color: #39FF14;
            background: rgba(57, 255, 20, 0.05);
        }

        .pay-card.secondary {
            border-color: #FFFF00;
            background: rgba(255, 255, 0, 0.05);
        }

        .pay-card.occasional {
            border-color: #FF007F;
            background: rgba(255, 0, 127, 0.05);
        }

        .cyber-input {
            background: rgba(0, 0, 0, 0.5);
            border: 1px solid #00FFFF;
            color: #00FFFF;
            padding: 0.75rem;
            border-radius: 6px;
            font-family: 'JetBrains Mono', monospace;
            width: 100%;
            transition: all 0.3s ease;
        }

        .cyber-input:focus {
            outline: none;
            border-color: #FF007F;
            box-shadow: 0 0 10px rgba(255, 0, 127, 0.3);
        }

        .cyber-button {
            background: linear-gradient(135deg, #16213E, #1A0B2E);
            border: 1px solid #00FFFF;
            color: #00FFFF;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-family: 'JetBrains Mono', monospace;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .cyber-button:hover {
            background: #00FFFF;
            color: #0A0A0F;
            box-shadow: 0 0 20px rgba(0, 255, 255, 0.5);
            transform: translateY(-2px);
        }

        .cyber-button.save {
            border-color: #39FF14;
            color: #39FF14;
        }

        .cyber-button.save:hover {
            background: #39FF14;
            color: #0A0A0F;
        }

        .cyber-button.danger {
            border-color: #FF007F;
            color: #FF007F;
        }

        .cyber-button.danger:hover {
            background: #FF007F;
            color: white;
        }

        .rate-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .rate-item {
            background: rgba(0, 255, 255, 0.1);
            border: 1px solid rgba(0, 255, 255, 0.3);
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
        }

        .electric-cyan { color: #00FFFF; }
        .electric-pink { color: #FF007F; }
        .neon-green { color: #39FF14; }
        .electric-yellow { color: #FFFF00; }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-scanner {
            width: 100px;
            height: 100px;
            border: 3px solid #16213E;
            border-top: 3px solid #00FFFF;
            border-radius: 50%;
            animation: cyber-spin 1s linear infinite;
        }

        @keyframes cyber-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="cyber-grid"></div>

    <div class="container mx-auto px-4 py-8" x-data="payCardManager()" x-init="loadPayCards()">
        <!-- Loading Overlay -->
        <div x-show="loading" class="loading-overlay">
            <div class="text-center">
                <div class="loading-scanner"></div>
                <p class="mt-4 electric-cyan text-lg">Processing...</p>
            </div>
        </div>

        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <h1 class="command-header">💳 PAY CARDS MANAGEMENT</h1>
            <a href="/dashboard" class="cyber-button">⬅ BACK TO DASHBOARD</a>
        </div>

        <!-- Success/Error Messages -->
        <div x-show="message" class="scanner-frame mb-6" :class="messageType === 'error' ? 'border-red-500' : 'border-green-400'">
            <p :class="messageType === 'error' ? 'text-red-400' : 'text-green-400'" x-text="message"></p>
        </div>

        <!-- Pay Cards -->
        <div class="space-y-6">
            <template x-for="card in payCards" :key="card.id">
                <div class="pay-card" :class="getCardClass(card.round_name)">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-xl font-bold electric-cyan">
                                Round <span x-text="card.round_number"></span>
                                (<span x-text="card.round_name"></span>)
                            </h3>
                            <p class="text-sm text-gray-400">Click rates to edit</p>
                        </div>
                        <div class="flex space-x-2">
                            <button @click="toggleEdit(card.id)" class="cyber-button" x-text="isEditing(card.id) ? 'Cancel' : 'Edit'"></button>
                            <button x-show="isEditing(card.id)" @click="saveCard(card)" class="cyber-button save">Save</button>
                        </div>
                    </div>

                    <!-- View Mode -->
                    <div x-show="!isEditing(card.id)" class="rate-grid">
                        <div class="rate-item">
                            <h4 class="text-sm electric-cyan mb-2">Postable</h4>
                            <p class="text-2xl font-bold neon-green" x-text="'£' + parseFloat(card.postable).toFixed(2)"></p>
                        </div>
                        <div class="rate-item">
                            <h4 class="text-sm electric-cyan mb-2">Small Packet</h4>
                            <p class="text-2xl font-bold neon-green" x-text="'£' + parseFloat(card.small_packet).toFixed(2)"></p>
                        </div>
                        <div class="rate-item">
                            <h4 class="text-sm electric-cyan mb-2">Packet</h4>
                            <p class="text-2xl font-bold neon-green" x-text="'£' + parseFloat(card.packet).toFixed(2)"></p>
                        </div>
                        <div class="rate-item">
                            <h4 class="text-sm electric-cyan mb-2">Standard</h4>
                            <p class="text-2xl font-bold neon-green" x-text="'£' + parseFloat(card.standard).toFixed(2)"></p>
                        </div>
                        <div x-show="card.heavy" class="rate-item">
                            <h4 class="text-sm electric-cyan mb-2">Heavy</h4>
                            <p class="text-2xl font-bold neon-green" x-text="'£' + parseFloat(card.heavy || 0).toFixed(2)"></p>
                        </div>
                        <div class="rate-item">
                            <h4 class="text-sm electric-cyan mb-2">Collections</h4>
                            <p class="text-2xl font-bold neon-green" x-text="'£' + parseFloat(card.collections).toFixed(2)"></p>
                        </div>
                    </div>

                    <!-- Edit Mode -->
                    <div x-show="isEditing(card.id)" class="rate-grid">
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Postable</label>
                            <input type="number" step="0.01" min="0" max="99.99"
                                   x-model="card.postable" class="cyber-input text-center">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Small Packet</label>
                            <input type="number" step="0.01" min="0" max="99.99"
                                   x-model="card.small_packet" class="cyber-input text-center">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Packet</label>
                            <input type="number" step="0.01" min="0" max="99.99"
                                   x-model="card.packet" class="cyber-input text-center">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Standard</label>
                            <input type="number" step="0.01" min="0" max="99.99"
                                   x-model="card.standard" class="cyber-input text-center">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Heavy</label>
                            <input type="number" step="0.01" min="0" max="99.99"
                                   x-model="card.heavy" class="cyber-input text-center"
                                   placeholder="Optional">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Collections</label>
                            <input type="number" step="0.01" min="0" max="99.99"
                                   x-model="card.collections" class="cyber-input text-center">
                        </div>
                    </div>

                    <!-- Earnings Calculator -->
                    <div class="mt-6 p-4 bg-black bg-opacity-50 rounded-lg">
                        <h4 class="text-lg electric-pink mb-3">💰 Earnings Calculator</h4>
                        <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
                            <div>
                                <label class="text-xs electric-cyan">Postable</label>
                                <input type="number" min="0" x-model="calculator[card.id].postable"
                                       @input="calculateEarnings(card.id)" class="cyber-input text-sm">
                            </div>
                            <div>
                                <label class="text-xs electric-cyan">Small Packets</label>
                                <input type="number" min="0" x-model="calculator[card.id].small_packet"
                                       @input="calculateEarnings(card.id)" class="cyber-input text-sm">
                            </div>
                            <div>
                                <label class="text-xs electric-cyan">Packets</label>
                                <input type="number" min="0" x-model="calculator[card.id].packet"
                                       @input="calculateEarnings(card.id)" class="cyber-input text-sm">
                            </div>
                            <div>
                                <label class="text-xs electric-cyan">Standard</label>
                                <input type="number" min="0" x-model="calculator[card.id].standard"
                                       @input="calculateEarnings(card.id)" class="cyber-input text-sm">
                            </div>
                            <div>
                                <label class="text-xs electric-cyan">Collections</label>
                                <input type="number" min="0" x-model="calculator[card.id].collections"
                                       @input="calculateEarnings(card.id)" class="cyber-input text-sm">
                            </div>
                            <div class="flex items-end">
                                <div class="text-center w-full">
                                    <p class="text-xs electric-yellow">Total</p>
                                    <p class="text-xl font-bold neon-green"
                                       x-text="'£' + (calculatorResults[card.id] || 0).toFixed(2)"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Add New Pay Card -->
        <div class="scanner-frame">
            <h3 class="text-xl font-bold electric-cyan mb-4">➕ Add New Pay Card</h3>
            <div x-data="{ showForm: false }">
                <button @click="showForm = !showForm" class="cyber-button" x-text="showForm ? 'Cancel' : 'Add New Round'"></button>

                <div x-show="showForm" class="mt-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="text-sm electric-cyan mb-2 block">Round Number</label>
                            <input type="text" x-model="newCard.round_number" class="cyber-input" placeholder="e.g. 593038">
                        </div>
                        <div>
                            <label class="text-sm electric-cyan mb-2 block">Round Name</label>
                            <input type="text" x-model="newCard.round_name" class="cyber-input" placeholder="e.g. Occasional">
                        </div>
                    </div>

                    <div class="rate-grid mb-4">
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Postable</label>
                            <input type="number" step="0.01" x-model="newCard.postable" class="cyber-input">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Small Packet</label>
                            <input type="number" step="0.01" x-model="newCard.small_packet" class="cyber-input">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Packet</label>
                            <input type="number" step="0.01" x-model="newCard.packet" class="cyber-input">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Standard</label>
                            <input type="number" step="0.01" x-model="newCard.standard" class="cyber-input">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Heavy (Optional)</label>
                            <input type="number" step="0.01" x-model="newCard.heavy" class="cyber-input">
                        </div>
                        <div class="rate-item">
                            <label class="text-sm electric-cyan mb-2 block">Collections</label>
                            <input type="number" step="0.01" x-model="newCard.collections" class="cyber-input">
                        </div>
                    </div>

                    <button @click="createCard()" class="cyber-button save">Create Pay Card</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function payCardManager() {
            return {
                loading: false,
                payCards: [],
                editingCards: {},
                message: '',
                messageType: 'success',
                calculator: {},
                calculatorResults: {},
                newCard: {
                    round_number: '',
                    round_name: '',
                    postable: '',
                    small_packet: '',
                    packet: '',
                    standard: '',
                    heavy: '',
                    collections: ''
                },

                async loadPayCards() {
                    this.loading = true;
                    try {
                        const response = await fetch('/api/pay-cards', {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Authorization': 'Bearer a86e5acabd7eaeb40c4ec0b0233c0a40e4b1869d4e70db1f'
                            }
                        });

                        const result = await response.json();
                        if (result.success) {
                            this.payCards = result.data;
                            this.initializeCalculators();
                        }
                    } catch (error) {
                        this.showMessage('Failed to load pay cards', 'error');
                        console.error(error);
                    } finally {
                        this.loading = false;
                    }
                },

                initializeCalculators() {
                    this.payCards.forEach(card => {
                        this.calculator[card.id] = {
                            postable: 0,
                            small_packet: 0,
                            packet: 0,
                            standard: 0,
                            collections: 0
                        };
                        this.calculatorResults[card.id] = 0;
                    });
                },

                calculateEarnings(cardId) {
                    const card = this.payCards.find(c => c.id === cardId);
                    const calc = this.calculator[cardId];

                    if (!card || !calc) return;

                    const total =
                        (calc.postable || 0) * parseFloat(card.postable) +
                        (calc.small_packet || 0) * parseFloat(card.small_packet) +
                        (calc.packet || 0) * parseFloat(card.packet) +
                        (calc.standard || 0) * parseFloat(card.standard) +
                        (calc.collections || 0) * parseFloat(card.collections);

                    this.calculatorResults[cardId] = total;
                },

                getCardClass(roundName) {
                    return roundName.toLowerCase();
                },

                isEditing(cardId) {
                    return this.editingCards[cardId] || false;
                },

                toggleEdit(cardId) {
                    this.editingCards[cardId] = !this.editingCards[cardId];
                },

                async saveCard(card) {
                    this.loading = true;
                    try {
                        const response = await fetch(`/api/pay-cards/${card.id}`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Authorization': 'Bearer a86e5acabd7eaeb40c4ec0b0233c0a40e4b1869d4e70db1f'
                            },
                            body: JSON.stringify({
                                round_name: card.round_name,
                                postable: card.postable,
                                small_packet: card.small_packet,
                                packet: card.packet,
                                standard: card.standard,
                                heavy: card.heavy,
                                collections: card.collections
                            })
                        });

                        const result = await response.json();
                        if (result.success) {
                            this.showMessage('Pay card updated successfully!', 'success');
                            this.editingCards[card.id] = false;
                        } else {
                            this.showMessage('Failed to update pay card', 'error');
                        }
                    } catch (error) {
                        this.showMessage('Error updating pay card', 'error');
                        console.error(error);
                    } finally {
                        this.loading = false;
                    }
                },

                async createCard() {
                    this.loading = true;
                    try {
                        const response = await fetch('/api/pay-cards', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Authorization': 'Bearer a86e5acabd7eaeb40c4ec0b0233c0a40e4b1869d4e70db1f'
                            },
                            body: JSON.stringify(this.newCard)
                        });

                        const result = await response.json();
                        if (result.success) {
                            this.showMessage('Pay card created successfully!', 'success');
                            this.loadPayCards(); // Refresh list
                            this.newCard = { // Reset form
                                round_number: '',
                                round_name: '',
                                postable: '',
                                small_packet: '',
                                packet: '',
                                standard: '',
                                heavy: '',
                                collections: ''
                            };
                        } else {
                            this.showMessage('Failed to create pay card', 'error');
                        }
                    } catch (error) {
                        this.showMessage('Error creating pay card', 'error');
                        console.error(error);
                    } finally {
                        this.loading = false;
                    }
                },

                showMessage(text, type = 'success') {
                    this.message = text;
                    this.messageType = type;
                    setTimeout(() => {
                        this.message = '';
                    }, 5000);
                }
            }
        }
    </script>
</body>
</html>
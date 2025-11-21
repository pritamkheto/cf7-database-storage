/**
 * CF7 Database Storage - Admin Interface (Vanilla JavaScript)
 */

(function($) {
    'use strict';

    // Application state
    const CF7DBApp = {
        currentPage: 1,
        totalPages: 1,
        selectedForm: 0,
        searchTerm: '',
        searchTimeout: null,
        expandedRows: [],
        isLoading: false,

        /**
         * Initialize the application
         */
        init: function() {
            this.cacheDom();
            this.bindEvents();
            this.loadSubmissions();
        },

        /**
         * Cache DOM elements
         */
        cacheDom: function() {
            this.$formFilter = $('#cf7db-form-filter');
            this.$searchInput = $('#cf7db-search');
            this.$exportBtn = $('#cf7db-export-btn');
            this.$loading = $('#cf7db-loading');
            this.$noData = $('#cf7db-no-data');
            this.$tableContainer = $('#cf7db-table-container');
            this.$submissionsBody = $('#cf7db-submissions-body');
            this.$prevBtn = $('#cf7db-prev-btn');
            this.$nextBtn = $('#cf7db-next-btn');
            this.$pageInfo = $('#cf7db-page-info');
        },

        /**
         * Bind event listeners
         */
        bindEvents: function() {
            const self = this;

            this.$formFilter.on('change', function() {
                self.selectedForm = parseInt($(this).val());
                self.currentPage = 1;
                self.loadSubmissions();
            });

            this.$searchInput.on('input', function() {
                self.debounceSearch();
            });

            this.$exportBtn.on('click', function() {
                self.exportCSV();
            });

            this.$prevBtn.on('click', function() {
                if (self.currentPage > 1) {
                    self.currentPage--;
                    self.loadSubmissions();
                }
            });

            this.$nextBtn.on('click', function() {
                if (self.currentPage < self.totalPages) {
                    self.currentPage++;
                    self.loadSubmissions();
                }
            });

            // Event delegation for dynamic elements
            this.$submissionsBody.on('click', '.cf7db-view-btn', function() {
                const id = $(this).data('id');
                self.toggleDataView(id);
            });

            this.$submissionsBody.on('click', '.cf7db-delete-btn', function() {
                const id = $(this).data('id');
                self.deleteSubmission(id);
            });
        },

        /**
         * Load submissions from server
         */
        loadSubmissions: function() {
            const self = this;

            if (this.isLoading) return;
            this.isLoading = true;

            this.showLoading();

            $.ajax({
                url: cf7dbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cf7db_get_submissions',
                    nonce: cf7dbAdmin.nonce,
                    form_id: this.selectedForm,
                    page: this.currentPage,
                    search: this.searchTerm
                },
                success: function(response) {
                    self.isLoading = false;
                    if (response.success) {
                        self.renderSubmissions(response.data.submissions);
                        self.totalPages = response.data.total_pages;
                        self.updatePagination();
                    } else {
                        self.showError(cf7dbAdmin.strings.loadFailed);
                    }
                },
                error: function() {
                    self.isLoading = false;
                    self.showError(cf7dbAdmin.strings.loadFailed);
                }
            });
        },

        /**
         * Render submissions in table
         */
        renderSubmissions: function(submissions) {
            this.$loading.hide();

            if (submissions.length === 0) {
                this.$tableContainer.hide();
                this.$noData.show();
                return;
            }

            this.$noData.hide();
            this.$tableContainer.show();

            let html = '';
            submissions.forEach(function(submission) {
                html += '<tr data-id="' + submission.id + '">';
                html += '<td>' + submission.id + '</td>';
                html += '<td><strong>' + CF7DBApp.escapeHtml(submission.form_title) + '</strong></td>';
                html += '<td>';
                html += '<button class="button button-small cf7db-view-btn" data-id="' + submission.id + '">View</button>';
                html += '<div class="cf7db-data-details" id="cf7db-details-' + submission.id + '" style="display:none;"></div>';
                html += '</td>';
                html += '<td>' + CF7DBApp.formatDate(submission.submitted_at) + '</td>';
                html += '<td>';
                html += '<button class="button button-small button-link-delete cf7db-delete-btn" data-id="' + submission.id + '">Delete</button>';
                html += '</td>';
                html += '</tr>';
            });

            this.$submissionsBody.html(html);
        },

        /**
         * Toggle data view for a submission
         */
        toggleDataView: function(id) {
            const $details = $('#cf7db-details-' + id);
            const $btn = $('.cf7db-view-btn[data-id="' + id + '"]');

            if ($details.is(':visible')) {
                $details.slideUp(200);
                $btn.text('View');
            } else {
                // Load data if not already loaded
                if ($details.html() === '') {
                    this.loadSubmissionDetails(id);
                } else {
                    $details.slideDown(200);
                    $btn.text('Hide');
                }
            }
        },

        /**
         * Load submission details
         */
        loadSubmissionDetails: function(id) {
            const $row = $('tr[data-id="' + id + '"]');
            const formData = $row.data('form-data');

            // Get the submission data from the row
            const self = this;

            $.ajax({
                url: cf7dbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cf7db_get_submissions',
                    nonce: cf7dbAdmin.nonce,
                    form_id: 0,
                    page: 1,
                    search: ''
                },
                success: function(response) {
                    if (response.success) {
                        const submission = response.data.submissions.find(s => s.id == id);
                        if (submission) {
                            self.renderSubmissionDetails(id, submission.form_data);
                        }
                    }
                }
            });
        },

        /**
         * Render submission details
         */
        renderSubmissionDetails: function(id, formDataJson) {
            const $details = $('#cf7db-details-' + id);
            const $btn = $('.cf7db-view-btn[data-id="' + id + '"]');

            try {
                const formData = JSON.parse(formDataJson);
                let html = '';

                for (let key in formData) {
                    if (formData.hasOwnProperty(key)) {
                        let value = formData[key];
                        if (Array.isArray(value)) {
                            value = value.join(', ');
                        }
                        html += '<div class="cf7db-data-row">';
                        html += '<strong>' + this.escapeHtml(key) + ':</strong> ';
                        html += this.escapeHtml(value);
                        html += '</div>';
                    }
                }

                $details.html(html);
                $details.slideDown(200);
                $btn.text('Hide');
            } catch (e) {
                $details.html('<p>Error loading data</p>');
            }
        },

        /**
         * Delete submission
         */
        deleteSubmission: function(id) {
            if (!confirm(cf7dbAdmin.strings.confirmDelete)) {
                return;
            }

            const self = this;
            const $btn = $('.cf7db-delete-btn[data-id="' + id + '"]');
            $btn.prop('disabled', true);

            $.ajax({
                url: cf7dbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cf7db_delete_submission',
                    nonce: cf7dbAdmin.nonce,
                    id: id
                },
                success: function(response) {
                    if (response.success) {
                        self.showSuccess(cf7dbAdmin.strings.deleteSuccess);
                        self.loadSubmissions();
                    } else {
                        self.showError(cf7dbAdmin.strings.deleteFailed);
                        $btn.prop('disabled', false);
                    }
                },
                error: function() {
                    self.showError(cf7dbAdmin.strings.deleteFailed);
                    $btn.prop('disabled', false);
                }
            });
        },

        /**
         * Export submissions as CSV
         */
        exportCSV: function() {
            const url = new URL(cf7dbAdmin.ajaxUrl);
            url.searchParams.append('action', 'cf7db_export_csv');
            url.searchParams.append('nonce', cf7dbAdmin.nonce);
            url.searchParams.append('form_id', this.selectedForm);
            url.searchParams.append('search', this.searchTerm);

            window.location.href = url.toString();
        },

        /**
         * Debounce search input
         */
        debounceSearch: function() {
            const self = this;
            clearTimeout(this.searchTimeout);

            this.searchTimeout = setTimeout(function() {
                self.searchTerm = self.$searchInput.val();
                self.currentPage = 1;
                self.loadSubmissions();
            }, 500);
        },

        /**
         * Update pagination controls
         */
        updatePagination: function() {
            this.$pageInfo.text('Page ' + this.currentPage + ' of ' + this.totalPages);

            this.$prevBtn.prop('disabled', this.currentPage === 1);
            this.$nextBtn.prop('disabled', this.currentPage === this.totalPages);

            if (this.totalPages <= 1) {
                $('#cf7db-pagination').hide();
            } else {
                $('#cf7db-pagination').show();
            }
        },

        /**
         * Show loading state
         */
        showLoading: function() {
            this.$loading.show();
            this.$noData.hide();
            this.$tableContainer.hide();
        },

        /**
         * Show success message
         */
        showSuccess: function(message) {
            this.showNotice(message, 'success');
        },

        /**
         * Show error message
         */
        showError: function(message) {
            this.showNotice(message, 'error');
        },

        /**
         * Show admin notice
         */
        showNotice: function(message, type) {
            const $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.cf7db-wrap h1').after($notice);

            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        },

        /**
         * Format date string
         */
        formatDate: function(dateString) {
            const date = new Date(dateString);
            return date.toLocaleString();
        },

        /**
         * Escape HTML
         */
        escapeHtml: function(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        if ($('#cf7db-app').length) {
            CF7DBApp.init();
        }
    });

})(jQuery);
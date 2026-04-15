document.addEventListener("DOMContentLoaded", function () {
    const profileInput = document.getElementById("new_profile_image");
    const submitProfileBtn = document.getElementById("submitProfileBtn");

    if (profileInput && submitProfileBtn) {
        profileInput.addEventListener("change", function () {
            if (this.files.length > 0) {
                submitProfileBtn.click();
            }
        });
    }

    const popupOverlay = document.getElementById("popupOverlay");
    if (popupOverlay) {
        setTimeout(() => {
            popupOverlay.style.opacity = "0";
            popupOverlay.style.transition = "opacity 0.4s ease";
            setTimeout(() => popupOverlay.remove(), 400);
        }, 2500);

        popupOverlay.addEventListener("click", () => {
            popupOverlay.remove();
        });
    }

    const dashboardSection = document.getElementById("dashboardSection");
    const appendicesSection = document.getElementById("appendicesSection");
    const appendicesToggleBtn = document.getElementById("appendicesToggleBtn");
    const backToDashboardBtn = document.getElementById("backToDashboardBtn");

    if (appendicesToggleBtn && dashboardSection && appendicesSection) {
        appendicesToggleBtn.addEventListener("click", function () {
            dashboardSection.classList.add("d-none");
            appendicesSection.classList.remove("d-none");
            window.scrollTo({ top: 0, behavior: "smooth" });
        });
    }

    if (backToDashboardBtn && dashboardSection && appendicesSection) {
        backToDashboardBtn.addEventListener("click", function () {
            appendicesSection.classList.add("d-none");
            dashboardSection.classList.remove("d-none");
            window.scrollTo({ top: 0, behavior: "smooth" });
        });
    }

    const notificationsModal = document.getElementById("notificationsModal");
    if (notificationsModal) {
        notificationsModal.addEventListener("show.bs.modal", function () {
            fetch("sales_analytics.php?action=mark_notifications_seen")
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.querySelectorAll(".notif-badge, .notif-badge-modal").forEach(el => {
                            el.textContent = "0";
                        });
                    }
                })
                .catch(error => {
                    console.error("Failed to mark notifications as seen:", error);
                });
        });
    }

    const analyticsData = window.salesAnalyticsData || {
        dailyLabels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
        dailySalesData: [0, 0, 0, 0, 0, 0, 0],
        monthlyLabels: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
        monthlyRevenueData: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
        categoryLabels: ["No Category"],
        categorySalesData: [1]
    };

    function percentFormatter(value, context) {
        const dataArr = context.chart.data.datasets[0].data;
        const sum = dataArr.reduce((a, b) => a + b, 0);
        if (sum <= 0) return "0%";
        return ((value / sum) * 100).toFixed(1) + "%";
    }

    const dailySalesCanvas = document.getElementById("dailySalesChart");
    if (dailySalesCanvas) {
        new Chart(dailySalesCanvas, {
            type: "line",
            data: {
                labels: analyticsData.dailyLabels,
                datasets: [{
                    label: "Daily Sales",
                    data: analyticsData.dailySalesData,
                    borderColor: "#0b2f85",
                    backgroundColor: "rgba(11, 47, 133, 0.10)",
                    tension: 0.38,
                    fill: false,
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: "#0b2f85",
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1600,
                    easing: "easeOutQuart"
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return " ₱" + Number(context.parsed.y).toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: 1,
                        grid: {
                            color: "#e0b165"
                        },
                        ticks: {
                            callback: function (value) {
                                return "₱" + Number(value).toLocaleString();
                            },
                            color: "#4e5f88"
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: "#5e79bd"
                        }
                    }
                }
            }
        });
    }

    const monthlyRevenueCanvas = document.getElementById("monthlyRevenueChart");
    if (monthlyRevenueCanvas) {
        new Chart(monthlyRevenueCanvas, {
            type: "bar",
            data: {
                labels: analyticsData.monthlyLabels,
                datasets: [{
                    label: "Monthly Revenue",
                    data: analyticsData.monthlyRevenueData,
                    backgroundColor: "#082b7a",
                    borderRadius: 0,
                    borderSkipped: false,
                    barThickness: 22
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1800,
                    easing: "easeOutBounce"
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return " ₱" + Number(context.parsed.y).toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: 1,
                        grid: {
                            color: "#7f7f7f"
                        },
                        ticks: {
                            callback: function (value) {
                                return "₱" + Number(value).toLocaleString();
                            },
                            color: "#4b4b4b"
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: "#4f6dcc"
                        }
                    }
                }
            }
        });
    }

    const categoryCanvas = document.getElementById("categoryChart");
    if (categoryCanvas) {
        Chart.register(ChartDataLabels);

        new Chart(categoryCanvas, {
            type: "pie",
            data: {
                labels: analyticsData.categoryLabels,
                datasets: [{
                    data: analyticsData.categorySalesData,
                    backgroundColor: [
                        "#2d7ac3",
                        "#031f67",
                        "#11a0d8",
                        "#6e91d9",
                        "#f3b647",
                        "#9b59b6",
                        "#18a95f",
                        "#d8525e"
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1800,
                    easing: "easeOutExpo"
                },
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: {
                            color: "#33456d",
                            boxWidth: 14,
                            font: {
                                weight: "bold"
                            }
                        }
                    },
                    datalabels: {
                        color: "#1d2f58",
                        font: {
                            weight: "bold",
                            size: 11
                        },
                        formatter: percentFormatter
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                const value = Number(context.raw);
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percent = total > 0 ? ((value / total) * 100).toFixed(2) : "0.00";
                                return ` ${context.label}: ${value} unit(s) - ${percent}%`;
                            }
                        }
                    }
                }
            }
        });
    }

    const exportPdfBtn = document.getElementById("exportPdfBtn");
    if (exportPdfBtn) {
        exportPdfBtn.addEventListener("click", async function () {
            const captureArea = document.getElementById("analyticsCaptureArea");
            if (!captureArea || !window.jspdf || !window.html2canvas) return;

            const { jsPDF } = window.jspdf;

            exportPdfBtn.disabled = true;
            exportPdfBtn.innerHTML = '<i class="bi bi-file-earmark-pdf-fill"></i> Exporting...';

            try {
                const canvas = await html2canvas(captureArea, {
                    scale: 2,
                    useCORS: true,
                    backgroundColor: "#dcdcdc"
                });

                const imgData = canvas.toDataURL("image/png");
                const pdf = new jsPDF("p", "mm", "a4");

                const pageWidth = 210;
                const pageHeight = 297;
                const imgWidth = pageWidth - 10;
                const imgHeight = (canvas.height * imgWidth) / canvas.width;

                let heightLeft = imgHeight;
                let position = 5;

                pdf.addImage(imgData, "PNG", 5, position, imgWidth, imgHeight);
                heightLeft -= pageHeight;

                while (heightLeft > 0) {
                    position = heightLeft - imgHeight + 5;
                    pdf.addPage();
                    pdf.addImage(imgData, "PNG", 5, position, imgWidth, imgHeight);
                    heightLeft -= pageHeight;
                }

                pdf.save("sales_analytics_dashboard.pdf");
            } catch (error) {
                alert("PDF export failed.");
            }

            exportPdfBtn.disabled = false;
            exportPdfBtn.innerHTML = '<i class="bi bi-file-earmark-pdf-fill"></i> Export PDF';
        });
    }

    const exportExcelBtn = document.getElementById("exportExcelBtn");
    if (exportExcelBtn) {
        exportExcelBtn.addEventListener("click", function () {
            const data = window.salesAnalyticsData || {};

            let csvContent = "data:text/csv;charset=utf-8,";

            csvContent += "Sales Analytics Dashboard\r\n";
            csvContent += "Range," + (data.rangeLabel || "") + "\r\n\r\n";

            csvContent += "Summary\r\n";
            csvContent += "Net Sales," + (data.netSales ?? 0) + "\r\n";
            csvContent += "Gross Revenue," + (data.grossRevenue ?? 0) + "\r\n";
            csvContent += "Transactions," + (data.totalTransactions ?? 0) + "\r\n";
            csvContent += "Sales Growth," + (data.salesGrowth ?? 0) + "%\r\n\r\n";

            csvContent += "Daily Sales\r\n";
            csvContent += "Day,Amount\r\n";
            (data.dailyLabels || []).forEach((label, index) => {
                csvContent += `${label},${(data.dailySalesData || [])[index] ?? 0}\r\n`;
            });
            csvContent += "\r\n";

            csvContent += "Monthly Revenue\r\n";
            csvContent += "Month,Amount\r\n";
            (data.monthlyLabels || []).forEach((label, index) => {
                csvContent += `${label},${(data.monthlyRevenueData || [])[index] ?? 0}\r\n`;
            });
            csvContent += "\r\n";

            csvContent += "Sales by Category\r\n";
            csvContent += "Category,Units Sold\r\n";
            (data.categoryLabels || []).forEach((label, index) => {
                csvContent += `${label},${(data.categorySalesData || [])[index] ?? 0}\r\n`;
            });

            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "sales_analytics_dashboard.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }
});
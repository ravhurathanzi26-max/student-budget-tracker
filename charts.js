// Dashboard bar chart
const spendingCtx = document.getElementById('spendingChart');
if(spendingCtx){
    const spendingChart = new Chart(spendingCtx, {
        type: 'bar',
        data: {
            labels: ['Income', 'Expense'],
            datasets:[{
                label:'Amount',
                data:[
                    parseFloat(document.querySelector('.card:nth-child(1) p').textContent.replace('R','').replace(',','')),
                    parseFloat(document.querySelector('.card:nth-child(2) p').textContent.replace('R','').replace(',',''))
                ],
                backgroundColor:['#4caf50','#f44336']
            }]
        },
        options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
    });
}

// Reports doughnut chart
const monthlyCtx = document.getElementById('monthlyChart');
if(monthlyCtx){
    const monthlyChart = new Chart(monthlyCtx,{
        type:'doughnut',
        data:{
            labels:['Income','Expense'],
            datasets:[{
                data:[
                    parseFloat(monthlyCtx.dataset.income||0),
                    parseFloat(monthlyCtx.dataset.expense||0)
                ],
                backgroundColor:['#4caf50','#f44336']
            }]
        },
        options:{ responsive:true, plugins:{legend:{position:'bottom'}} }
    });
}
